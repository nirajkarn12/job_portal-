<?php

namespace App\Grids;

class JobCategoryGrid
{
    public static function headers(): array
    {
        return [
            'name' => 'Category',
            'slug' => 'Slug',
            'jobs_count' => 'Vacancies',
        ];
    }
}
