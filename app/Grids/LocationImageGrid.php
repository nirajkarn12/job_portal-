<?php

namespace App\Grids;

class LocationImageGrid
{
    public static function headers(): array
    {
        return [
            'name' => 'Location',
            'location_image' => 'Image',
        ];
    }
}
