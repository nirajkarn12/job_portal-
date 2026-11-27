<?php

namespace App\Grids;

class SponsoredAdvertisementGrid
{
    public static function headers(): array
    {
        return [
            'title' => 'Advertisement',
            'sponsored_advertisement_image' => 'Image',
            'position_label' => 'Position',
            'link_url' => 'Link URL',
            'sort_order' => 'Order',
            'is_active' => 'Active',
        ];
    }
}
