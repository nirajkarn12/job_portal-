<?php

namespace App\Grids;

class UserSessionGrid
{
    public static function headers(): array
    {
        return [
            'user.name' => 'User',
            'ip_address' => 'IP address',
            'last_activity' => 'Last activity',
        ];
    }
}
