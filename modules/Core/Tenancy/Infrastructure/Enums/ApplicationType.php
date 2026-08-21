<?php

declare(strict_types=1);

namespace Jmf\Core\Tenancy\Infrastructure\Enums;

/**
 * Natureza do sistema conectado (`SYSTEM_DESIGN §7.1`).
 *
 * Enum PHP backed sobre `VARCHAR(32) ascii` — nunca `ENUM` do MySQL, porque
 * alterá-lo é `ALTER TABLE` bloqueante (`§6.4`). É este enum, e o teste sobre
 * ele, que garante o valor válido.
 *
 * Os sete casos são exatamente os de `§7.1`, sem acréscimo.
 *
 * O sétimo caso é vocabulário de setor, permitido **como valor** por **D-10** e
 * ratificado em **D-28** com entrada em `docs/glossary/allowed-core-enum-values.txt`.
 * Como estrutura — classe, namespace, diretório, identificador — o termo
 * continua proibido dentro do Core, e este comentário evita escrevê-lo por isso:
 * a barreira lexical não abre exceção para comentário, e está certa em não abrir.
 */
enum ApplicationType: string
{
    case Pdv = 'pdv';
    case Crm = 'crm';
    case Marketplace = 'marketplace';
    case Insurance = 'insurance';
    case Beauty = 'beauty';
    case Affiliate = 'affiliate';
    case Custom = 'custom';
}
