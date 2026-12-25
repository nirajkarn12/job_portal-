@props(['name'])

<svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($name)
        @case('home')
            <path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-6v-6h-4v6H4a1 1 0 0 1-1-1z"/>
            @break
        @case('settings')
            <path d="M12 8.5a3.5 3.5 0 1 0 0 7 3.5 3.5 0 0 0 0-7Z"/>
            <path d="m19.4 15 .1.1 1.1.9-1.6 2.8-1.4-.5a7.8 7.8 0 0 1-1.6.9l-.2 1.5h-3.2l-.2-1.5a7.8 7.8 0 0 1-1.6-.9l-1.4.5-1.6-2.8 1.1-.9a7 7 0 0 1 0-1.8l-1.1-.9 1.6-2.8 1.4.5a7.8 7.8 0 0 1 1.6-.9l.2-1.5h3.2l.2 1.5a7.8 7.8 0 0 1 1.6.9l1.4-.5 1.6 2.8-1.1.9a7 7 0 0 1 0 1.8Z"/>
            @break
        @case('media')
            <rect x="3" y="4" width="18" height="16" rx="2"/>
            <circle cx="8.5" cy="9" r="1.5"/>
            <path d="m21 15-5-5L5 20"/>
            @break
        @case('external')
            <path d="M14 4h6v6"/>
            <path d="m20 4-9 9"/>
            <path d="M18 13v6a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h6"/>
            @break
        @case('companies')
            <path d="M3 21h18"/>
            <path d="M5 21V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16"/>
            <path d="M9 7h2M9 11h2M9 15h2m4-8h2m-2 4h2m-2 4h2"/>
            @break
        @case('categories')
            <rect x="3" y="4" width="8" height="7" rx="1"/>
            <rect x="13" y="4" width="8" height="7" rx="1"/>
            <rect x="3" y="13" width="8" height="7" rx="1"/>
            <rect x="13" y="13" width="8" height="7" rx="1"/>
            @break
        @case('jobs')
            <rect x="3" y="7" width="18" height="13" rx="2"/>
            <path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2m-13 5h18m-11 0v2h4v-2"/>
            @break
        @case('applications')
            <path d="M7 3h7l5 5v13H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z"/>
            <path d="M14 3v5h5m-9 5h5m-5 4h5"/>
            @break
        @case('users')
            <circle cx="9" cy="8" r="3"/>
            <path d="M3 20v-1a6 6 0 0 1 12 0v1Zm13-9a3 3 0 1 0-1-5.8m2 8a5 5 0 0 1 4 5v1h-3"/>
            @break
        @case('trainers')
            <circle cx="12" cy="8" r="3.5"/>
            <path d="M5 21v-1a7 7 0 0 1 14 0v1"/>
            <path d="m18.5 4 .7 1.4 1.6.2-1.2 1.1.3 1.6-1.4-.8-1.4.8.3-1.6-1.2-1.1 1.6-.2z"/>
            @break
        @case('trainings')
            <rect x="3" y="5" width="18" height="16" rx="2"/>
            <path d="M16 3v4M8 3v4M3 10h18m-13 4h2m4 0h2m-8 3h2"/>
            @break
        @case('blogs')
            <path d="M5 3h14a2 2 0 0 1 2 2v16H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z"/>
            <path d="M7 7h10M7 11h10M7 15h6"/>
            @break
        @case('registrations')
            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
            <circle cx="9" cy="7" r="4"/>
            <path d="M20 8v6m-3-3h6"/>
            @break
        @case('sessions')
            <circle cx="12" cy="12" r="9"/>
            <path d="M12 7v5l3 2"/>
            @break
        @case('logout')
            <path d="M10 17l5-5-5-5m5 5H3"/>
            <path d="M12 3h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/>
            @break
        @case('notifications')
            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/>
            <path d="M10 21h4"/>
            @break
        @case('profile')
            <circle cx="12" cy="8" r="4"/>
            <path d="M4 21a8 8 0 0 1 16 0"/>
            @break
        @case('add')
            <circle cx="12" cy="12" r="9"/>
            <path d="M12 8v8m-4-4h8"/>
            @break
    @endswitch
</svg>
