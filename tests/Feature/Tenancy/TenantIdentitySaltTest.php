<?php

declare(strict_types=1);

namespace Tests\Feature\Tenancy;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Jmf\Core\Tenancy\Application\Actions\CreateTenantAction;
use Jmf\Core\Tenancy\Infrastructure\Models\Tenant;
use LogicException;
use Tests\TestCase;

/**
 * `tenants.identity_salt` — sal por tenant do HMAC de identity keys
 * (`SYSTEM_DESIGN §7.1`, `§35.3`; decisão **D-26**).
 *
 * O campo tem três propriedades que precisam valer ao mesmo tempo:
 *
 *   1. é gerado pela plataforma e nunca aceito de fora (mass assignment);
 *   2. nunca sai em resposta JSON;
 *   3. é guardado cifrado, e volta íntegro na leitura.
 *
 * Antes desta correção, `CreateTenantAction` gravava `random_bytes(255)` cru: o
 * valor não era UTF-8 válido, o campo estava em `$fillable` e fora de
 * `$hidden`, e `json_encode()` sobre o model falhava.
 */
class TenantIdentitySaltTest extends TestCase
{
    // ---------------------------------------------------------------- geração

    public function test_a_new_tenant_receives_an_identity_salt_automatically(): void
    {
        $tenant = (new CreateTenantAction)->execute('salt-gen', 'Salt Gen');

        $this->assertNotSame('', $tenant->identitySalt());
        $this->assertSame(
            Tenant::IDENTITY_SALT_BYTES,
            strlen($tenant->identitySalt()),
            'o sal precisa ter o tamanho declarado em IDENTITY_SALT_BYTES'
        );
    }

    public function test_the_salt_is_generated_on_any_creation_path(): void
    {
        // Sem passar pela Action: a invariante é do model, não do caso de uso.
        $tenant = Tenant::create([
            'uuid' => (string) Str::uuid(),
            'slug' => 'salt-direct',
            'name' => 'Salt Direct',
            'settings' => [],
        ]);

        $this->assertSame(Tenant::IDENTITY_SALT_BYTES, strlen($tenant->identitySalt()));
    }

    // --------------------------------------------------------------- entropia

    public function test_two_tenants_receive_different_salts(): void
    {
        $action = new CreateTenantAction;

        $first = $action->execute('salt-entropy-a', 'Entropy A');
        $second = $action->execute('salt-entropy-b', 'Entropy B');

        $this->assertNotSame(
            $first->identitySalt(),
            $second->identitySalt(),
            'sal repetido entre tenants permitiria correlacionar o mesmo titular '.
            'nos dois — exatamente o que o sal por tenant existe para impedir'
        );
    }

    public function test_salts_do_not_repeat_across_many_tenants(): void
    {
        $action = new CreateTenantAction;
        $salts = [];

        for ($i = 0; $i < 12; $i++) {
            $salts[] = $action->execute("salt-unique-{$i}", "Unique {$i}")->identitySalt();
        }

        $this->assertCount(12, array_unique($salts, SORT_STRING));
    }

    // ------------------------------------------------------------ persistência

    public function test_the_salt_survives_the_create_reload_cycle(): void
    {
        $created = (new CreateTenantAction)->execute('salt-roundtrip', 'Salt Roundtrip');
        $original = $created->identitySalt();

        $reloaded = Tenant::findBySlug('salt-roundtrip');

        $this->assertNotNull($reloaded);
        $this->assertSame(
            $original,
            $reloaded->identitySalt(),
            'o sal precisa voltar do banco byte a byte'
        );
        $this->assertSame(Tenant::IDENTITY_SALT_BYTES, strlen($reloaded->identitySalt()));
    }

    public function test_the_column_stores_the_encrypted_envelope_and_not_the_salt(): void
    {
        $tenant = (new CreateTenantAction)->execute('salt-at-rest', 'Salt At Rest');

        /** @var object{identity_salt: string} $row */
        $row = DB::table('tenants')->where('id', $tenant->id)->first(['identity_salt']);
        $stored = $row->identity_salt;

        $this->assertNotSame(
            $tenant->identitySalt(),
            $stored,
            'a coluna nao pode guardar o sal em claro (SYSTEM_DESIGN §7.1: "cifrado")'
        );

        $this->assertSame(
            $tenant->identitySalt(),
            Crypt::decryptString($stored),
            'o conteudo da coluna precisa ser o envelope cifrado do sal'
        );
    }

    public function test_the_encrypted_envelope_fits_the_column(): void
    {
        $tenant = (new CreateTenantAction)->execute('salt-fits', 'Salt Fits');

        /** @var object{identity_salt: string} $row */
        $row = DB::table('tenants')->where('id', $tenant->id)->first(['identity_salt']);

        // Se o envelope estourasse a coluna, o MySQL truncaria ou recusaria e o
        // sal se tornaria irrecuperável. A folga é o que D-26 justifica.
        $this->assertLessThanOrEqual(512, strlen($row->identity_salt));
    }

    // ----------------------------------------------------------- mass assignment

    public function test_an_external_payload_cannot_set_the_salt(): void
    {
        $forged = str_repeat('A', Tenant::IDENTITY_SALT_BYTES);

        $tenant = (new CreateTenantAction)->execute(
            'salt-forged',
            'Salt Forged',
            // O caminho externo real: `--settings` do comando artisan cai aqui.
            ['identity_salt' => $forged],
        );

        $this->assertNotSame(
            $forged,
            $tenant->identitySalt(),
            'payload externo nao pode plantar um sal escolhido por quem chama'
        );
        $this->assertSame(Tenant::IDENTITY_SALT_BYTES, strlen($tenant->identitySalt()));
    }

    public function test_mass_assignment_on_the_model_cannot_set_the_salt(): void
    {
        $forged = str_repeat('B', Tenant::IDENTITY_SALT_BYTES);

        $tenant = Tenant::create([
            'uuid' => (string) Str::uuid(),
            'slug' => 'salt-mass-assign',
            'name' => 'Salt Mass Assign',
            'settings' => [],
            'identity_salt' => $forged,
        ]);

        $this->assertNotSame($forged, $tenant->identitySalt());
        $this->assertNotContains('identity_salt', $tenant->getFillable());
    }

    public function test_the_salt_cannot_be_changed_after_creation(): void
    {
        $tenant = (new CreateTenantAction)->execute('salt-immutable', 'Salt Immutable');

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Cannot update identity_salt');

        $tenant->identity_salt = random_bytes(Tenant::IDENTITY_SALT_BYTES);
        $tenant->save();
    }

    public function test_updating_other_attributes_does_not_disturb_the_salt(): void
    {
        $tenant = (new CreateTenantAction)->execute('salt-untouched', 'Salt Untouched');
        $original = $tenant->identitySalt();

        $tenant->update(['name' => 'Nome Novo']);

        $this->assertSame($original, $tenant->fresh()?->identitySalt());
    }

    // ------------------------------------------------------------ serialização

    public function test_the_tenant_serializes_to_json_without_error(): void
    {
        $tenant = (new CreateTenantAction)->execute('salt-json', 'Salt Json');

        $json = json_encode($tenant);

        $this->assertNotFalse(
            $json,
            'json_encode falhou: '.json_last_error_msg()
        );
        $this->assertSame(JSON_ERROR_NONE, json_last_error());
        $this->assertJson($json);
    }

    public function test_the_salt_is_absent_from_array_and_json_representations(): void
    {
        $tenant = (new CreateTenantAction)->execute('salt-hidden', 'Salt Hidden');

        $this->assertArrayNotHasKey('identity_salt', $tenant->toArray());
        $this->assertStringNotContainsString('identity_salt', $tenant->toJson());
        $this->assertStringNotContainsString('identity_salt', (string) json_encode($tenant));
    }

    public function test_the_salt_bytes_never_appear_in_the_serialized_payload(): void
    {
        $tenant = (new CreateTenantAction)->execute('salt-not-leaked', 'Salt Not Leaked');

        $json = json_encode($tenant);

        // Sem esta guarda o teste passaria vacuamente: `json_encode` devolvendo
        // `false` também "não contém" o sal.
        $this->assertNotFalse($json, 'json_encode falhou: '.json_last_error_msg());
        $this->assertJson($json);

        $this->assertStringNotContainsString(bin2hex($tenant->identitySalt()), $json);
        $this->assertStringNotContainsString(base64_encode($tenant->identitySalt()), $json);
        $this->assertStringNotContainsString($tenant->identitySalt(), $json);
    }

    public function test_a_collection_of_tenants_serializes_without_error(): void
    {
        $action = new CreateTenantAction;
        $action->execute('salt-collection-a', 'Collection A');
        $action->execute('salt-collection-b', 'Collection B');

        $json = json_encode(Tenant::all());

        $this->assertNotFalse($json, 'json_encode falhou: '.json_last_error_msg());
        $this->assertStringNotContainsString('identity_salt', (string) $json);
    }
}
