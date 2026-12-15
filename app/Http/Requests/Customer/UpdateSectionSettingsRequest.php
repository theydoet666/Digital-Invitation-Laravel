<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSectionSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $invitation = $this->route('invitation');

        return $this->user() !== null && $invitation !== null && $this->user()->can('update', $invitation);
    }

    public function rules(): array
    {
        return [
            'show_countdown' => ['nullable', 'boolean'],
            'show_story' => ['nullable', 'boolean'],
            'show_gallery' => ['nullable', 'boolean'],
            'show_rsvp' => ['nullable', 'boolean'],
            'show_comments' => ['nullable', 'boolean'],
            'show_gift' => ['nullable', 'boolean'],
            'show_guest_name' => ['nullable', 'boolean'],
            'opening_text' => ['nullable', 'string', 'max:2000'],
            'closing_text' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
