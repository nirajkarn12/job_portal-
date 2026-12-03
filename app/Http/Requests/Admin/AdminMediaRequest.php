<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class AdminMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,gif,webp,bmp,pdf,doc,docx,rtf,odt,txt', 'max:10240'],
            'visibility' => ['required', 'in:public,private'],
            'alt_text' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $file = $this->file('file');
                if (
                    $this->input('visibility') === 'public'
                    && $file
                    && $file->isValid()
                    && ! in_array($file->getMimeType(), [
                        'image/jpeg',
                        'image/png',
                        'image/gif',
                        'image/webp',
                        'image/bmp',
                    ], true)
                ) {
                    $validator->errors()->add('visibility', 'Only image files can be marked public.');
                }
            },
        ];
    }
}
