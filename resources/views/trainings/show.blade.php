@extends('layouts.public')

@section('title', $training->title)

@section('content')
<a class="subtle-link public-back-link" href="{{ route('trainings.index') }}">← All trainings</a>
<article class="training-detail">
    <div class="training-detail-banner">
        @if ($training->bannerMedia() || $training->banner_path)
            <img src="{{ route('trainings.banner', ['training' => $training, 'v' => $training->bannerMedia()?->id]) }}" alt="Banner for {{ $training->title }}" decoding="async">
        @elseif ($training->banner_url)
            <img src="{{ $training->banner_url }}" alt="Banner for {{ $training->title }}" decoding="async">
        @else
            <span class="training-image-placeholder" aria-hidden="true">Professional training</span>
        @endif
    </div>
    <div class="training-detail-layout">
        <div class="training-main-column">
            <p class="eyebrow">PROFESSIONAL TRAINING</p>
            <h1>{{ $training->title }}</h1>
            @if ($training->tagline)<p class="training-detail-tagline">{{ $training->tagline }}</p>@endif
            <dl class="training-facts">
                <div><dt>Date</dt><dd>{{ $training->starts_on->format('M j, Y') }}{{ $training->ends_on->ne($training->starts_on) ? ' – '.$training->ends_on->format('M j, Y') : '' }}</dd></div>
                <div><dt>Sessions</dt><dd>{{ $training->session_count }}</dd></div>
                <div><dt>Timing</dt><dd>{{ $training->timing }}</dd></div>
                <div><dt>Venue</dt><dd>{{ $training->venue }}</dd></div>
                <div><dt>Total duration</dt><dd>{{ rtrim(rtrim(number_format((float) $training->duration_hours, 2), '0'), '.') }} hours</dd></div>
                @if ($training->registration_deadline)
                    <div><dt>Last date to register</dt><dd>{{ $training->registration_deadline->format('M j, Y') }}</dd></div>
                @endif
                @if ($training->seat_limit)
                    <div><dt>Seats</dt><dd>{{ max(0, $training->seat_limit - $training->active_registrations_count) }} remaining</dd></div>
                @endif
            </dl>
            @if ($training->summary_markdown)
                <section class="training-summary markdown-content">
                    <h2>About this training</h2>
                    {!! \Illuminate\Support\Str::markdown($training->summary_markdown, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}
                </section>
            @endif
            <section class="trainer-card">
                @if ($training->trainer->photoMedia() || $training->trainer->photo_path)
                    <img src="{{ route('trainers.photo', ['trainer' => $training->trainer, 'v' => $training->trainer->photoMedia()?->id]) }}" alt="">
                @elseif ($training->trainer->photo_url)
                    <img src="{{ $training->trainer->photo_url }}" alt="">
                @endif
                <div>
                    <p class="eyebrow">YOUR TRAINER</p>
                    <h2>{{ $training->trainer->name }}</h2>
                    <p>{{ $training->trainer->role }}</p>
                    @if ($training->trainer->bio)<p>{{ $training->trainer->bio }}</p>@endif
                </div>
            </section>
        </div>
        <aside class="registration-card">
            <h2>Register for this training</h2>
            @if ($training->registrationIsOpen())
                <p>Complete the form to reserve your place.</p>
                <form class="registration-form" method="POST" action="{{ route('trainings.register', $training) }}">
                    @csrf
                    <label for="student_name">Full name *</label>
                    <input id="student_name" name="name" value="{{ old('name') }}" required maxlength="191" autocomplete="name">
                    @error('name') <span class="field-error">{{ $message }}</span> @enderror
                    <label for="student_email">Email *</label>
                    <input id="student_email" name="email" type="email" value="{{ old('email') }}" required maxlength="191" autocomplete="email">
                    @error('email') <span class="field-error">{{ $message }}</span> @enderror
                    <label for="student_phone">Phone</label>
                    <input id="student_phone" name="phone" value="{{ old('phone') }}" maxlength="40" autocomplete="tel">
                    @error('phone') <span class="field-error">{{ $message }}</span> @enderror
                    <label for="student_organization">Organization</label>
                    <input id="student_organization" name="organization" value="{{ old('organization') }}" maxlength="191" autocomplete="organization">
                    @error('organization') <span class="field-error">{{ $message }}</span> @enderror
                    <label for="student_notes">Note (optional)</label>
                    <textarea id="student_notes" name="notes" rows="3">{{ old('notes') }}</textarea>
                    @error('notes') <span class="field-error">{{ $message }}</span> @enderror
                    <button class="primary-button" type="submit">Register now</button>
                </form>
            @else
                <p class="registration-closed">Registration is currently closed or all seats have been filled.</p>
                @error('registration') <span class="field-error">{{ $message }}</span> @enderror
            @endif
        </aside>
    </div>
</article>
@endsection
