<?php

namespace App\Services;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class ShieldGeneratorService
{
    /**
     * @return array{ok: bool, output: string, total_permissions: int, role: string}
     */
    public function generateAndSync(string $roleName = 'super_admin', ?string $panel = null): array
    {
        $params = ['--all' => true];
        if (filled($panel)) {
            $params['--panel'] = $panel;
        }

        $exitCode = Artisan::call('shield:generate', $params);
        $output = trim(Artisan::output());

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $totalPermissions = 0;
        if (Schema::hasTable('permissions')) {
            $totalPermissions = Permission::query()->count();

            if (Schema::hasTable('roles')) {
                $role = Role::query()->where('name', $roleName)->first();
                if ($role) {
                    $role->syncPermissions(Permission::all());
                }
            }
        }

        Artisan::call('optimize:clear');

        $ok = $exitCode === 0;
        Log::info('ShieldGeneratorService::generateAndSync', [
            'ok' => $ok,
            'role' => $roleName,
            'total_permissions' => $totalPermissions,
            'output' => $output,
        ]);

        return [
            'ok' => $ok,
            'output' => $output,
            'total_permissions' => $totalPermissions,
            'role' => $roleName,
        ];
    }
}