@extends('layouts.panel')

@section('page-title', 'Edit profile')

@section('panel-content')
<section class="account-page account-profile-page" aria-labelledby="account-profile-title">
    <div class="account-card">
        <p class="portal-eyebrow">ACCOUNT SETTINGS</p>
        <h1 id="account-profile-title">Edit your profile</h1>
        <p class="account-intro">Only your own profile information can be changed here.</p>

        <form class="account-form" method="POST" enctype="multipart/form-data" action="{{ route('account.profile.update') }}">
            @csrf
            @method('PUT')

            <div class="account-profile-basics">
                <div class="account-field">
                    <label for="profile-name">Full name</label>
                    <input id="profile-name" name="name" value="{{ old('name', $account->name) }}" maxlength="255" required>
                    @error('name') <span class="field-error">{{ $message }}</span> @enderror
                </div>
                <div class="account-field">
                    <label for="profile-email">Email address</label>
                    <input id="profile-email" name="email" type="email" value="{{ old('email', $account->email) }}" maxlength="191" required>
                    @error('email') <span class="field-error">{{ $message }}</span> @enderror
                </div>
                <div class="account-field">
                    <label for="profile-phone">Phone</label>
                    <input id="profile-phone" name="phone" value="{{ old('phone', $account->phone) }}" maxlength="40">
                    @error('phone') <span class="field-error">{{ $message }}</span> @enderror
                </div>
                <div class="account-field">
                    <label for="profile-headline">Professional headline</label>
                    <input id="profile-headline" name="headline" value="{{ old('headline', $account->headline) }}" maxlength="191">
                    @error('headline') <span class="field-error">{{ $message }}</span> @enderror
                </div>
                <div class="account-field">
                    <label for="profile-location">Location</label>
                    <input id="profile-location" name="location" value="{{ old('location', $account->location) }}" maxlength="191">
                    @error('location') <span class="field-error">{{ $message }}</span> @enderror
                </div>
                <div class="account-field account-field-bio">
                    <label for="profile-bio">About you</label>
                    <textarea id="profile-bio" name="bio" rows="4">{{ old('bio', $account->bio) }}</textarea>
                    @error('bio') <span class="field-error">{{ $message }}</span> @enderror
                </div>
            </div>

            <fieldset class="account-employer-fields account-profile-photo">
                <legend>Profile photo</legend>
                @if ($account->profilePhoto())
                    <img class="profile-photo-preview" src="{{ route('account.profile.photo') }}" alt="Current profile photo">
                @endif
                <label for="profile-photo-file">Upload a profile photo (JPG, PNG, GIF or WEBP; max 5 MB)</label>
                <input id="profile-photo-file" name="profile_photo_file" type="file" accept=".jpg,.jpeg,.png,.gif,.webp,.bmp">
                @error('profile_photo_file') <span class="field-error">{{ $message }}</span> @enderror
                @if ($account->profilePhoto())
                    <label class="account-remember" for="remove-profile-photo">
                        <input id="remove-profile-photo" name="remove_profile_photo" type="checkbox" value="1">
                        <span>Remove current profile photo</span>
                    </label>
                @endif
            </fieldset>

            <fieldset class="account-employer-fields account-password-fields">
                <legend>Change password</legend>
                <p class="account-field-hint">Leave these fields blank to keep your current password.</p>
                <div class="account-password-grid">
                    <div class="account-field">
                        <label for="current-password">Current password</label>
                        <input id="current-password" name="current_password" type="password" autocomplete="current-password">
                        @error('current_password') <span class="field-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="account-field">
                        <label for="new-password">New password</label>
                        <input id="new-password" name="password" type="password" autocomplete="new-password" minlength="8">
                        @error('password') <span class="field-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="account-field">
                        <label for="new-password-confirmation">Confirm new password</label>
                        <input id="new-password-confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8">
                    </div>
                </div>
            </fieldset>

            @if ($account->isCandidate())
                @php
                    $candidateProfile = $account->candidateProfile;
                    $skills = old('candidate_profile.skills', $candidateProfile?->skills ?? ['']);
                    $education = old('candidate_profile.education', $candidateProfile?->education ?? [[]]);
                    $experience = old('candidate_profile.experience', $candidateProfile?->experience ?? [[]]);
                    $skills = is_array($skills) && $skills !== [] ? $skills : [''];
                    $education = is_array($education) && $education !== [] ? $education : [[]];
                    $experience = is_array($experience) && $experience !== [] ? $experience : [[]];
                @endphp
                <fieldset class="account-employer-fields account-career-profile" data-career-profile>
                    <legend>Career profile</legend>
                    <p class="account-field-hint">Add your skills, education, and work history to improve future job matches and career guidance.</p>

                    <div class="career-profile-section">
                        <h2>Skills</h2>
                        <div data-career-repeater="skills" data-next-index="{{ count($skills) }}">
                            <div data-career-rows>
                                @foreach ($skills as $index => $skill)
                                    <div data-career-row="{{ $index }}">
                                        <label for="career-skill-{{ $index }}">Skill</label>
                                        <input id="career-skill-{{ $index }}" name="candidate_profile[skills][{{ $index }}]" value="{{ $skill }}" maxlength="191">
                                        <button class="portal-text-link" type="button" data-career-remove>Remove skill</button>
                                    </div>
                                @endforeach
                            </div>
                            <button class="portal-text-link" type="button" data-career-add>Add a skill</button>
                            <template data-career-template>
                                <div data-career-row="__INDEX__">
                                    <label for="career-skill-__INDEX__">Skill</label>
                                    <input id="career-skill-__INDEX__" name="candidate_profile[skills][__INDEX__]" maxlength="191">
                                    <button class="portal-text-link" type="button" data-career-remove>Remove skill</button>
                                </div>
                            </template>
                        </div>
                        @foreach ($errors->get('candidate_profile.skills.*') as $message)
                            <span class="field-error">{{ $message }}</span>
                        @endforeach
                    </div>

                    <div class="career-profile-section">
                        <h2>Education</h2>
                        <div data-career-repeater="education" data-next-index="{{ count($education) }}">
                            <div data-career-rows>
                                @foreach ($education as $index => $item)
                                    <div data-career-row="{{ $index }}">
                                        <label for="career-education-institution-{{ $index }}">Institution</label>
                                        <input id="career-education-institution-{{ $index }}" name="candidate_profile[education][{{ $index }}][institution]" value="{{ old("candidate_profile.education.$index.institution", $item['institution'] ?? '') }}" maxlength="191">
                                        @error("candidate_profile.education.$index.institution") <span class="field-error">{{ $message }}</span> @enderror
                                        <label for="career-education-qualification-{{ $index }}">Qualification</label>
                                        <input id="career-education-qualification-{{ $index }}" name="candidate_profile[education][{{ $index }}][qualification]" value="{{ old("candidate_profile.education.$index.qualification", $item['qualification'] ?? '') }}" maxlength="191">
                                        @error("candidate_profile.education.$index.qualification") <span class="field-error">{{ $message }}</span> @enderror
                                        <label for="career-education-field-{{ $index }}">Field of study</label>
                                        <input id="career-education-field-{{ $index }}" name="candidate_profile[education][{{ $index }}][field_of_study]" value="{{ old("candidate_profile.education.$index.field_of_study", $item['field_of_study'] ?? '') }}" maxlength="191">
                                        <label for="career-education-start-{{ $index }}">Start year</label>
                                        <input id="career-education-start-{{ $index }}" name="candidate_profile[education][{{ $index }}][start_year]" type="number" min="1900" max="{{ now()->year + 10 }}" value="{{ old("candidate_profile.education.$index.start_year", $item['start_year'] ?? '') }}">
                                        <label for="career-education-end-{{ $index }}">End year</label>
                                        <input id="career-education-end-{{ $index }}" name="candidate_profile[education][{{ $index }}][end_year]" type="number" min="1900" max="{{ now()->year + 10 }}" value="{{ old("candidate_profile.education.$index.end_year", $item['end_year'] ?? '') }}">
                                        <button class="portal-text-link" type="button" data-career-remove>Remove education</button>
                                    </div>
                                @endforeach
                            </div>
                            <button class="portal-text-link" type="button" data-career-add>Add education</button>
                            <template data-career-template>
                                <div data-career-row="__INDEX__">
                                    <label for="career-education-institution-__INDEX__">Institution</label>
                                    <input id="career-education-institution-__INDEX__" name="candidate_profile[education][__INDEX__][institution]" maxlength="191">
                                    <label for="career-education-qualification-__INDEX__">Qualification</label>
                                    <input id="career-education-qualification-__INDEX__" name="candidate_profile[education][__INDEX__][qualification]" maxlength="191">
                                    <label for="career-education-field-__INDEX__">Field of study</label>
                                    <input id="career-education-field-__INDEX__" name="candidate_profile[education][__INDEX__][field_of_study]" maxlength="191">
                                    <label for="career-education-start-__INDEX__">Start year</label>
                                    <input id="career-education-start-__INDEX__" name="candidate_profile[education][__INDEX__][start_year]" type="number" min="1900" max="{{ now()->year + 10 }}">
                                    <label for="career-education-end-__INDEX__">End year</label>
                                    <input id="career-education-end-__INDEX__" name="candidate_profile[education][__INDEX__][end_year]" type="number" min="1900" max="{{ now()->year + 10 }}">
                                    <button class="portal-text-link" type="button" data-career-remove>Remove education</button>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="career-profile-section">
                        <h2>Work experience</h2>
                        <div data-career-repeater="experience" data-next-index="{{ count($experience) }}">
                            <div data-career-rows>
                                @foreach ($experience as $index => $item)
                                    <div data-career-row="{{ $index }}">
                                        <label for="career-experience-title-{{ $index }}">Job title</label>
                                        <input id="career-experience-title-{{ $index }}" name="candidate_profile[experience][{{ $index }}][job_title]" value="{{ old("candidate_profile.experience.$index.job_title", $item['job_title'] ?? '') }}" maxlength="191">
                                        @error("candidate_profile.experience.$index.job_title") <span class="field-error">{{ $message }}</span> @enderror
                                        <label for="career-experience-employer-{{ $index }}">Employer</label>
                                        <input id="career-experience-employer-{{ $index }}" name="candidate_profile[experience][{{ $index }}][employer]" value="{{ old("candidate_profile.experience.$index.employer", $item['employer'] ?? '') }}" maxlength="191">
                                        @error("candidate_profile.experience.$index.employer") <span class="field-error">{{ $message }}</span> @enderror
                                        <label for="career-experience-location-{{ $index }}">Location</label>
                                        <input id="career-experience-location-{{ $index }}" name="candidate_profile[experience][{{ $index }}][location]" value="{{ old("candidate_profile.experience.$index.location", $item['location'] ?? '') }}" maxlength="191">
                                        <label for="career-experience-start-{{ $index }}">Start date</label>
                                        <input id="career-experience-start-{{ $index }}" name="candidate_profile[experience][{{ $index }}][started_on]" type="date" value="{{ old("candidate_profile.experience.$index.started_on", $item['started_on'] ?? '') }}">
                                        <label for="career-experience-end-{{ $index }}">End date</label>
                                        <input id="career-experience-end-{{ $index }}" name="candidate_profile[experience][{{ $index }}][ended_on]" type="date" value="{{ old("candidate_profile.experience.$index.ended_on", $item['ended_on'] ?? '') }}">
                                        <input type="hidden" name="candidate_profile[experience][{{ $index }}][current]" value="0">
                                        <label class="account-remember" for="career-experience-current-{{ $index }}">
                                            <input id="career-experience-current-{{ $index }}" name="candidate_profile[experience][{{ $index }}][current]" type="checkbox" value="1" @checked(old("candidate_profile.experience.$index.current", $item['current'] ?? false))>
                                            <span>Current role</span>
                                        </label>
                                        <label for="career-experience-description-{{ $index }}">Description</label>
                                        <textarea id="career-experience-description-{{ $index }}" name="candidate_profile[experience][{{ $index }}][description]" rows="3">{{ old("candidate_profile.experience.$index.description", $item['description'] ?? '') }}</textarea>
                                        <button class="portal-text-link" type="button" data-career-remove>Remove experience</button>
                                    </div>
                                @endforeach
                            </div>
                            <button class="portal-text-link" type="button" data-career-add>Add experience</button>
                            <template data-career-template>
                                <div data-career-row="__INDEX__">
                                    <label for="career-experience-title-__INDEX__">Job title</label>
                                    <input id="career-experience-title-__INDEX__" name="candidate_profile[experience][__INDEX__][job_title]" maxlength="191">
                                    <label for="career-experience-employer-__INDEX__">Employer</label>
                                    <input id="career-experience-employer-__INDEX__" name="candidate_profile[experience][__INDEX__][employer]" maxlength="191">
                                    <label for="career-experience-location-__INDEX__">Location</label>
                                    <input id="career-experience-location-__INDEX__" name="candidate_profile[experience][__INDEX__][location]" maxlength="191">
                                    <label for="career-experience-start-__INDEX__">Start date</label>
                                    <input id="career-experience-start-__INDEX__" name="candidate_profile[experience][__INDEX__][started_on]" type="date">
                                    <label for="career-experience-end-__INDEX__">End date</label>
                                    <input id="career-experience-end-__INDEX__" name="candidate_profile[experience][__INDEX__][ended_on]" type="date">
                                    <input type="hidden" name="candidate_profile[experience][__INDEX__][current]" value="0">
                                    <label class="account-remember" for="career-experience-current-__INDEX__">
                                        <input id="career-experience-current-__INDEX__" name="candidate_profile[experience][__INDEX__][current]" type="checkbox" value="1">
                                        <span>Current role</span>
                                    </label>
                                    <label for="career-experience-description-__INDEX__">Description</label>
                                    <textarea id="career-experience-description-__INDEX__" name="candidate_profile[experience][__INDEX__][description]" rows="3"></textarea>
                                    <button class="portal-text-link" type="button" data-career-remove>Remove experience</button>
                                </div>
                            </template>
                        </div>
                    </div>

                    <label for="career-interests">Career interests and goals</label>
                    <textarea id="career-interests" name="candidate_profile[career_interests]" rows="4" maxlength="10000">{{ old('candidate_profile.career_interests', $candidateProfile?->career_interests) }}</textarea>
                    @error('candidate_profile.career_interests') <span class="field-error">{{ $message }}</span> @enderror

                    <label class="account-remember" for="ai-processing-consent">
                        <input type="hidden" name="candidate_profile[ai_processing_consent]" value="0">
                        <input id="ai-processing-consent" name="candidate_profile[ai_processing_consent]" type="checkbox" value="1" @checked(old('candidate_profile.ai_processing_consent', $candidateProfile?->hasCurrentAiProcessingConsent() ?? false))>
                        <span>Allow my career profile and CV details to be processed by AI features. This is optional and can be withdrawn here at any time.</span>
                    </label>
                    @error('candidate_profile.ai_processing_consent') <span class="field-error">{{ $message }}</span> @enderror
                </fieldset>

                <fieldset class="account-employer-fields">
                    <legend>Resume</legend>
                    <label for="resume-url">External resume link</label>
                    <input id="resume-url" name="resume_url" type="url" value="{{ old('resume_url', $account->resume_url) }}" placeholder="https://">
                    @error('resume_url') <span class="field-error">{{ $message }}</span> @enderror

                    <label for="resume-file">Upload a resume (max 10 MB)</label>
                    <input id="resume-file" name="resume_file" type="file" accept=".pdf,.doc,.docx,.rtf,.odt,.txt,.jpg,.jpeg,.png,.gif,.webp,.bmp">
                    @error('resume_file') <span class="field-error">{{ $message }}</span> @enderror

                    @if ($account->resumeMedia() || ($account->resume_path && $account->resume_original_name))
                        <a class="subtle-link" href="{{ route('account.profile.resume') }}">Download current resume: {{ $account->resumeMedia()?->name ?: $account->resume_original_name }}</a>
                        <label class="account-remember" for="remove-resume">
                            <input id="remove-resume" name="remove_resume" type="checkbox" value="1">
                            <span>Remove current resume</span>
                        </label>
                    @endif
                </fieldset>
            @endif

            @if ($account->isEmployer() && $account->company)
                <fieldset class="account-employer-fields">
                    <legend>Company profile</legend>
                    <label for="company-name">Company name</label>
                    <input id="company-name" name="company_name" value="{{ old('company_name', $account->company->name) }}" maxlength="191" required>
                    @error('company_name') <span class="field-error">{{ $message }}</span> @enderror

                    <label for="company-email">Company email</label>
                    <input id="company-email" name="company_email" type="email" value="{{ old('company_email', $account->company->email) }}" maxlength="191">
                    @error('company_email') <span class="field-error">{{ $message }}</span> @enderror

                    <label for="company-phone">Company phone</label>
                    <input id="company-phone" name="company_phone" value="{{ old('company_phone', $account->company->phone) }}" maxlength="40">
                    @error('company_phone') <span class="field-error">{{ $message }}</span> @enderror

                    <label for="company-website">Website (HTTPS)</label>
                    <input id="company-website" name="company_website" type="url" value="{{ old('company_website', $account->company->website) }}" placeholder="https://">
                    @error('company_website') <span class="field-error">{{ $message }}</span> @enderror

                    <label for="company-industry">Industry</label>
                    <input id="company-industry" name="company_industry" value="{{ old('company_industry', $account->company->industry) }}" maxlength="100">
                    @error('company_industry') <span class="field-error">{{ $message }}</span> @enderror

                    <label for="company-location">Company location</label>
                    <input id="company-location" name="company_location" value="{{ old('company_location', $account->company->location) }}" maxlength="191">
                    @error('company_location') <span class="field-error">{{ $message }}</span> @enderror

                    <label for="company-address">Company address</label>
                    <textarea id="company-address" name="company_address" rows="3">{{ old('company_address', $account->company->address) }}</textarea>
                    @error('company_address') <span class="field-error">{{ $message }}</span> @enderror
                    <p class="account-field-hint">Company approval and job listings are managed by the portal administrators.</p>
                </fieldset>
            @endif

            @if ($account->isTrainer() && $account->trainer)
                <fieldset class="account-employer-fields">
                    <legend>Trainer photo</legend>
                    @if ($account->trainer->photoMedia() || $account->trainer->photo_path)
                        <img class="company-logo-preview company-logo-large" src="{{ route('trainers.photo', ['trainer' => $account->trainer, 'v' => $account->trainer->photoMedia()?->id ?? $account->trainer->updated_at?->format('Uu')]) }}" alt="Current trainer photo">
                    @endif
                    <label for="trainer-photo">Upload profile photo (max 5 MB)</label>
                    <input id="trainer-photo" name="photo_file" type="file" accept=".jpg,.jpeg,.png,.gif,.webp,.bmp">
                    @error('photo_file') <span class="field-error">{{ $message }}</span> @enderror
                    @if ($account->trainer->photoMedia() || $account->trainer->photo_path)
                        <label class="account-remember" for="remove-photo">
                            <input id="remove-photo" name="remove_photo" type="checkbox" value="1">
                            <span>Remove current photo</span>
                        </label>
                    @endif
                </fieldset>
            @endif

            <div class="account-form-actions">
                <button class="job-search-submit" type="submit">Save profile</button>
            </div>
        </form>

        <p class="account-switch-link"><a href="{{ $account->isTrainer() ? route('trainer.dashboard') : route('admin.dashboard') }}">Back to dashboard</a></p>
    </div>
</section>
@endsection
