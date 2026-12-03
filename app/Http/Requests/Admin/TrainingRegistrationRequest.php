<?php

namespace App\Http\Requests\Admin;

use App\Models\TrainingRegistration;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TrainingRegistrationRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $email = $this->input('email');
        if (is_string($email)) {
            $this->merge(['email' => mb_strtolower(trim($email))]);
        }
    }

    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        $registration = $this->route('trainingRegistration');

        return [
            'training_id' => ['required', 'integer', 'exists:trainings,id'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'name' => ['required', 'string', 'max:191'],
            'email' => [
                'required',
                'email',
                'max:191',
                Rule::unique('training_registrations', 'email')
                    ->where(fn ($query) => $query->where('training_id', $this->input('training_id')))
                    ->ignore($registration),
            ],
            'phone' => ['nullable', 'string', 'max:40'],
            'organization' => ['nullable', 'string', 'max:191'],
            'notes' => ['nullable', 'string', 'max:20000'],
            'status' => ['required', Rule::in(TrainingRegistration::STATUSES)],
            'registered_at' => ['nullable', 'date'],
        ];
    }
}
