<?php

namespace App\Grids;

class BlogPostGrid
{
    public static function headers(): array
    {
        return [
            'title' => 'Title',
            'status' => 'Status',
            'published_at' => 'Publish date',
            'updated_at' => 'Updated',
        ];
    }
}
