<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;

class ImportGuestsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $invitation = $this->route('invitation');

        return $this->user() !== null
            && $invitation !== null
            && $this->user()->can('update', $invitation);
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'file.mimes' => 'File import harus berupa CSV (.csv) atau teks (.txt).',
            'file.max' => 'Ukuran file import maksimal 2 MB.',
        ];
    }
}
