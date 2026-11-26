<?php

namespace App\Grids;

class CompanyGrid
{
    public static function headers(): array
    {
        return [
            'name' => 'Company',
            'logo_original_name' => 'Logo',
            'industry' => 'Industry',
            'location' => 'Location',
            'jobs_count' => 'Vacancies',
            'is_active' => 'Status',
        ];
    }
}
