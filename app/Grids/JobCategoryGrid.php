<?php

namespace App\Grids;

class JobCategoryGrid
{
    public static function headers(): array
    {
        return [
            'name' => 'Category',
            'category_image' => 'Image',
            'slug' => 'Slug',
            'jobs_count' => 'Vacancies',
        ];
    }
}
