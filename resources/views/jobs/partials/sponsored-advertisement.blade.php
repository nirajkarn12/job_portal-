<aside class="sponsored-ad sponsored-ad-{{ $placement }}" aria-label="Sponsored advertisement">
    @if ($advertisement->link_url)
        <a href="{{ $advertisement->link_url }}" target="_blank" rel="noopener noreferrer sponsored">
            <img src="{{ route('sponsored-advertisements.image', ['sponsoredAdvertisement' => $advertisement, 'v' => $advertisement->imageMedia()?->id]) }}" alt="{{ $advertisement->title }}" loading="lazy" decoding="async">
        </a>
    @else
        <img src="{{ route('sponsored-advertisements.image', ['sponsoredAdvertisement' => $advertisement, 'v' => $advertisement->imageMedia()?->id]) }}" alt="{{ $advertisement->title }}" loading="lazy" decoding="async">
    @endif
    <span class="sponsored-ad-label">Sponsored</span>
</aside>
