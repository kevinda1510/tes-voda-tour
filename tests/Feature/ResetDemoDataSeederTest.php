<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\ResetDemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class ResetDemoDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_preserves_accounts_and_replaces_existing_records_with_demo_data(): void
    {
        $role = Role::query()->create([
            'slug' => 'admin',
            'name' => 'Akun Tetap',
            'permissions' => ['clients.manage' => true],
        ]);
        $account = User::factory()->create([
            'role_id' => $role->id,
            'name' => 'Akun Tetap',
            'email' => 'akun.tetap@example.test',
        ]);
        $passwordHash = $account->password;
        $client = Client::query()->create([
            'client_code' => 'CL-OLD-001',
            'name' => 'Data Lama',
        ]);

        $this->seed(ResetDemoDataSeeder::class);

        $account->refresh();
        $role->refresh();

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('roles', 1);
        $this->assertSame('Akun Tetap', $account->name);
        $this->assertSame('akun.tetap@example.test', $account->email);
        $this->assertSame($passwordHash, $account->password);
        $this->assertSame(['clients.manage' => true], $role->permissions);
        $this->assertDatabaseMissing('clients', ['id' => $client->id]);
        $this->assertDatabaseHas('clients', ['client_code' => 'CL-2611-001']);
    }

    public function test_reset_refuses_non_local_environment_without_deleting_records(): void
    {
        $role = Role::query()->create([
            'slug' => 'admin',
            'name' => 'Akun Tetap',
        ]);
        User::factory()->create(['role_id' => $role->id]);
        $client = Client::query()->create([
            'client_code' => 'CL-KEEP-001',
            'name' => 'Data yang Harus Tetap',
        ]);
        $this->app['env'] = 'production';
        $this->assertSame('production', $this->app->environment());
        $exceptionMessage = null;

        try {
            $this->app->make(ResetDemoDataSeeder::class)->run();
        } catch (RuntimeException $exception) {
            $exceptionMessage = $exception->getMessage();
        }

        $this->assertSame(
            'Reset data demo hanya boleh dijalankan di environment lokal atau testing.',
            $exceptionMessage,
        );
        $this->assertDatabaseHas('clients', ['id' => $client->id]);
    }
}
