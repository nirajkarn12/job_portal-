<?php

namespace App\Grids;

class AdminUserGrid
{
    public static function headers(): array
    {
        return [
            'name' => 'Name',
            'email' => 'Email',
            'account_type' => 'Account type',
            'company.name' => 'Company',
            'resume_original_name' => 'Resume',
            'is_admin' => 'Admin',
            'created_at' => 'Joined',
        ];
    }
}
