<?php

namespace App\Grids;

class TrainingRegistrationGrid
{
    public static function headers(): array
    {
        return [
            'training.title' => 'Training',
            'name' => 'Student',
            'email' => 'Email',
            'phone' => 'Phone',
            'organization' => 'Organization',
            'registered_at' => 'Registered',
            'status' => 'Status',
        ];
    }
}
