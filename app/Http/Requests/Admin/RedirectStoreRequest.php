<?php

namespace App\Http\Requests\Admin;

use App\Models\Redirect;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class RedirectStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Redirect::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'from_path' => ['required', 'string', 'max:255', 'regex:/^\//', Rule::unique('redirects', 'from_path')],
            'to_path' => ['nullable', 'string', 'max:255', 'regex:/^\//', 'different:from_path'],
            'code' => ['required', 'integer', Rule::in([301, 410])],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $code = $this->input('code');

            if (in_array($code, [301, '301'], true) && ! $this->filled('to_path')) {
                $validator->errors()->add('to_path', 'Path tujuan wajib diisi untuk redirect 301.');
            }

            if (in_array($code, [410, '410'], true) && $this->input('to_path') !== null) {
                $validator->errors()->add('to_path', 'Path tujuan harus kosong untuk redirect 410.');
            }
        });
    }
}
