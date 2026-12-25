<a
    class="employer-marquee-item"
    href="{{ route('companies.show', ['company' => $company->slug]) }}"
    aria-label="{{ $company->name }}, {{ $company->jobs_count }} open {{ \Illuminate\Support\Str::plural('role', $company->jobs_count) }}"
    @if ($decorative) tabindex="-1" @endif
>
    @if ($company->logoMedia() || $company->logo_path)
        <img src="{{ route('companies.logo', ['company' => $company->slug, 'v' => $company->logoMedia()?->id]) }}" alt="" loading="lazy">
    @elseif ($company->logo_url)
        <img src="{{ $company->logo_url }}" alt="" loading="lazy">
    @else
        <span class="employer-logo-fallback" aria-hidden="true">{{ mb_substr($company->name, 0, 1) }}</span>
    @endif
</a>
