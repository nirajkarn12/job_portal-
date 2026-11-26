<?php

namespace App\Grids;

class TrainingGrid
{
    public static function headers(): array
    {
        return [
            'title' => 'Training',
            'trainer.name' => 'Trainer',
            'starts_on' => 'Starts',
            'ends_on' => 'Ends',
            'registrations_count' => 'Students',
            'status' => 'Status',
        ];
    }
}
