<?php

namespace App\Filament\Resources\Shield;

use App\Filament\Resources\Shield\CustomRoleResource\Pages;
use BezhanSalleh\FilamentShield\Resources\RoleResource as BaseRoleResource;

class CustomRoleResource extends BaseRoleResource
{
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRoles::route('/'),
            'create' => Pages\CreateRole::route('/create'),
            'view' => Pages\ViewRole::route('/{record}'),
            'edit' => Pages\EditRole::route('/{record}/edit'),
        ];
    }
}