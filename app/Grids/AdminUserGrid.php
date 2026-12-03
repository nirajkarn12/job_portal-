<?php

namespace App\Grids;

class AdminUserGrid
{
    public static function headers(): array
    {
        return [
            'name' => 'Name',
            'email' => 'Email',
            'role_label' => 'Role',
            'company.name' => 'Company',
            'resume_original_name' => 'Resume',
            'created_at' => 'Joined',
        ];
    }
}
