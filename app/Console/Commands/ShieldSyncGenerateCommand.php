<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class ShieldSyncGenerateCommand extends Command
{
    protected $signature = 'shield:sync-generate
        {--panel= : Nama panel Filament tertentu (opsional)}
        {--role=super_admin : Role yang otomatis diberi permission baru}';

    protected $description = 'Generate permission & policy Filament Shield, sinkronkan ke role admin, lalu tampilkan status sukses di terminal.';

    public function handle(): int
    {
        $panel = $this->option('panel');
        $roleName = (string) $this->option('role');

        $this->info('Memulai generate Filament Shield...');

        $params = ['--all' => true];
        if (filled($panel)) {
            $params['--panel'] = $panel;
        }

        $exitCode = Artisan::call('shield:generate', $params);
        $shieldOutput = trim(Artisan::output());

        if ($exitCode !== self::SUCCESS) {
            $this->error('Gagal menjalankan shield:generate.');
            if ($shieldOutput !== '') {
                $this->line($shieldOutput);
            }

            return self::FAILURE;
        }

        if ($shieldOutput !== '') {
            $this->line($shieldOutput);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $assignedCount = 0;
        if (Schema::hasTable('roles') && Schema::hasTable('permissions')) {
            $role = Role::query()->where('name', $roleName)->first();
            if ($role) {
                $before = $role->permissions()->count();
                $role->syncPermissions(Permission::all());
                $after = $role->permissions()->count();
                $assignedCount = max(0, $after - $before);
            }
        }

        Artisan::call('optimize:clear');

        $this->newLine();
        $this->components->info("SUKSES: Filament Shield berhasil di-generate & disinkronkan (role: {$roleName}, permission baru: {$assignedCount}, cache dibersihkan).");

        return self::SUCCESS;
    }
}