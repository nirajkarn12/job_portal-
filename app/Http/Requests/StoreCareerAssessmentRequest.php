<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCareerAssessmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isCandidate() ?? false;
    }

    public function rules(): array
    {
        return [
            'source' => ['required', 'in:upload,existing'],
            'resume_file' => [
                'nullable',
                'required_if:source,upload',
                'prohibited_if:source,existing',
                'file',
                'mimes:pdf,docx',
                'max:'.(int) config('ai.resume_max_kb', 10240),
            ],
        ];
    }
}
