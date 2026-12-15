<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;

class StoreMusicRequest extends FormRequest
{
    public function authorize(): bool
    {
        $invitation = $this->route('invitation');

        return $this->user() !== null && $invitation !== null && $this->user()->can('update', $invitation);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'file' => ['nullable', 'file', 'mimes:mp3,wav,ogg', 'max:10240'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
