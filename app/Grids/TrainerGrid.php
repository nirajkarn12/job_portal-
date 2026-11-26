<?php

namespace App\Grids;

class TrainerGrid
{
    public static function headers(): array
    {
        return [
            'name' => 'Trainer',
            'role' => 'Role',
            'email' => 'Email',
            'trainings_count' => 'Trainings',
            'is_active' => 'Status',
        ];
    }
}
