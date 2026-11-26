<?php

namespace App\Grids;

class JobGrid
{
    public static function headers(): array
    {
        return [
            'title' => 'Vacancy',
            'company.name' => 'Company',
            'category.name' => 'Category',
            'employment_type' => 'Employment',
            'location' => 'Location',
            'status' => 'Status',
            'application_deadline' => 'Deadline',
        ];
    }
}
