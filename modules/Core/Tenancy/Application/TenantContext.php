<?php

declare(strict_types=1);

namespace Jmf\Core\Tenancy\Application;

use Closure;
use Illuminate\Container\Container;
use Jmf\Core\Tenancy\Domain\TenantContextMissingException;
use LogicException;

/**
 * Contexto de tenant ativo — camada 2 das 8 defesas de isolamento
 * (ARCHITECTURE.md §10.2; docs/adr/0002-multi-tenancy-strategy.md).
 *
 * O estado vive numa INSTÂNCIA registrada com escopo de container
 * (`scoped` em CoreServiceProvider), não em propriedade estática. A diferença
 * é de segurança, não de estilo: uma propriedade estática sobrevive ao fim de
 * um job dentro de `queue:work`, e o job seguinte herdaria em silêncio o tenant
 * do anterior. Com escopo de container, o worker descarta a instância a cada
 * volta do laço (`Worker::daemon()` chama `forgetScopedInstances()`), e o
 * TenantContextLifecycle garante a limpeza também nos caminhos que não passam
 * por esse reset — inclusive quando o job termina em exceção.
 *
 * A fachada estática é preservada de propósito: é a API documentada na ADR-0002
 * e a única forma de o global scope de BelongsToTenant alcançar o contexto de
 * dentro de um closure de boot de model.
 */
final class TenantContext
{
    private ?int $tenantId = null;

    /**
     * Estabelece o tenant ativo. Idempotente para o mesmo valor; rejeita troca.
     *
     * A imutabilidade dentro de um ciclo é o que impede um caminho de código
     * de "corrigir" o tenant no meio de uma operação já em andamento.
     */
    public function bind(int $tenantId): void
    {
        if ($this->tenantId !== null && $this->tenantId !== $tenantId) {
            throw new LogicException(
                'TenantContext ja definido para o tenant '.$this->tenantId.
                '. Nao pode mudar para o tenant '.$tenantId.' no mesmo ciclo de request/job. '.
                'O contexto e estabelecido exatamente uma vez e permanece imutavel.'
            );
        }

        $this->tenantId = $tenantId;
    }

    /** Tenant ativo. Ausência é falha ruidosa, nunca um `null` que vaza adiante. */
    public function current(): int
    {
        if ($this->tenantId === null) {
            throw TenantContextMissingException::operationRequiresContext();
        }

        return $this->tenantId;
    }

    /** Tenant ativo ou `null`. Uso restrito a quem gerencia o próprio ciclo de vida. */
    public function currentOrNull(): ?int
    {
        return $this->tenantId;
    }

    public function hasTenant(): bool
    {
        return $this->tenantId !== null;
    }

    public function clear(): void
    {
        $this->tenantId = null;
    }

    // -------------------------------------------------------------------------
    // Fachada estática sobre a instância com escopo de container.
    // -------------------------------------------------------------------------

    public static function set(int $tenantId): void
    {
        self::instance()->bind($tenantId);
    }

    public static function tenantId(): int
    {
        return self::instance()->current();
    }

    public static function isSet(): bool
    {
        return self::instance()->hasTenant();
    }

    public static function reset(): void
    {
        self::instance()->clear();
    }

    public static function currentTenantId(): ?int
    {
        return self::instance()->currentOrNull();
    }

    /**
     * Executa uma operação sob um tenant e restaura o contexto anterior no fim,
     * inclusive quando a operação lança.
     *
     * É o ciclo `resolve → set → executar → clear` em uma única expressão, e o
     * jeito recomendado de um job estabelecer o próprio contexto: o `finally`
     * remove a possibilidade de esquecer a limpeza.
     *
     * @template TReturn
     *
     * @param  Closure(): TReturn  $operation
     * @return TReturn
     */
    public static function runFor(int $tenantId, Closure $operation)
    {
        $context = self::instance();
        $previous = $context->tenantId;

        $context->tenantId = null;
        $context->bind($tenantId);

        try {
            return $operation();
        } finally {
            $context->tenantId = $previous;
        }
    }

    private static function instance(): self
    {
        $container = Container::getInstance();

        if (! $container->bound(self::class)) {
            throw new LogicException(
                'TenantContext nao esta registrado no container. '.
                'CoreServiceProvider deve registra-lo com `scoped()` antes de qualquer '.
                'operacao multi-tenant — sem isso cada chamada resolveria uma instancia '.
                'nova e o contexto se perderia em silencio.'
            );
        }

        /** @var self $context */
        $context = $container->make(self::class);

        return $context;
    }
}
