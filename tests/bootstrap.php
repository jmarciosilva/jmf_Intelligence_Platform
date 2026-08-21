<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Bootstrap da suíte — ambiente de teste determinístico (F1.3.1)
|--------------------------------------------------------------------------
|
| Fonte única do ambiente em que a suíte roda.
|
| O container exporta DB_*, QUEUE_CONNECTION, CACHE_STORE e afins como
| variáveis de ambiente REAIS, via `env_file` do compose. Elas chegam ao PHP em
| `$_SERVER`, e é de `$_SERVER` que o `env()` do Laravel lê.
|
| O `<env force="true">` do PHPUnit escreve em `putenv()` e em `$_ENV`, mas NÃO
| em `$_SERVER` — então, sozinho, ele não vence o ambiente do container. Era por
| isso que a suíte rodava contra o banco e a fila de DESENVOLVIMENTO mesmo com o
| phpunit.xml declarando outra coisa: os jobs iam para o Redis real e nunca
| executavam, e o `migrate:fresh` do RefreshDatabase apontava para o banco de
| trabalho do desenvolvedor.
|
| Escrever nos três lugares elimina a ambiguidade, seja qual for a ordem de
| precedência do adapter em uso.
*/

require __DIR__.'/../vendor/autoload.php';

$testEnvironment = [
    'APP_ENV' => 'testing',
    'APP_MAINTENANCE_DRIVER' => 'file',
    'BCRYPT_ROUNDS' => '4',
    'BROADCAST_CONNECTION' => 'null',
    'CACHE_STORE' => 'array',

    // Banco DEDICADO. `migrate:fresh` derruba TODAS as tabelas do banco em que
    // roda: apontá-lo para o banco de desenvolvimento destruiria o ambiente a
    // cada execução. Criado por docker/mysql/initdb/01-create-test-database.sh.
    'DB_CONNECTION' => 'mysql',
    'DB_DATABASE' => 'jmf_testing',
    'DB_URL' => '',

    'MAIL_MAILER' => 'array',

    // `sync` para que o job execute no processo do teste — é exatamente o
    // cenário que os testes de isolamento precisam observar.
    'QUEUE_CONNECTION' => 'sync',

    'SESSION_DRIVER' => 'array',
    'PULSE_ENABLED' => 'false',
    'TELESCOPE_ENABLED' => 'false',
    'NIGHTWATCH_ENABLED' => 'false',
];

foreach ($testEnvironment as $key => $value) {
    $_ENV[$key] = $value;
    $_SERVER[$key] = $value;
    putenv("{$key}={$value}");
}
