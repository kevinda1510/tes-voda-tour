<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class ResetDemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Reset data demo hanya boleh dijalankan di environment lokal atau testing.');
        }

        $connection = (string) config('database.default');
        if (! in_array($connection, ['mysql', 'sqlite'], true)) {
            throw new RuntimeException('Reset data demo hanya mendukung koneksi database lokal.');
        }

        if ($connection === 'mysql') {
            $host = (string) config('database.connections.mysql.host');
            if (! in_array($host, ['localhost', '127.0.0.1', '::1', 'mysql'], true)) {
                throw new RuntimeException('Reset data demo ditolak karena host database bukan host lokal.');
            }
        }

        if (! User::query()->exists()) {
            throw new RuntimeException('Data tidak di-reset karena tidak ada akun yang dapat dipertahankan.');
        }

        $preservedTables = [
            (new Role)->getTable(),
            (new User)->getTable(),
            'migrations',
        ];
        $schema = $connection === 'mysql' ? DB::connection()->getDatabaseName() : null;
        $tables = Schema::getTableListing($schema, false);

        DB::transaction(function () use ($preservedTables, $tables): void {
            Schema::disableForeignKeyConstraints();

            try {
                foreach ($tables as $table) {
                    if (! in_array($table, $preservedTables, true)) {
                        DB::table($table)->delete();
                    }
                }
            } finally {
                Schema::enableForeignKeyConstraints();
            }

            $this->callWith(VodaTripSeeder::class, ['preserveAccounts' => true]);
        });
    }
}
