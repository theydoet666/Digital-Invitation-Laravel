<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCoupleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $invitation = $this->route('invitation');

        return $this->user() !== null && $invitation !== null && $this->user()->can('update', $invitation);
    }

    public function rules(): array
    {
        return [
            'groom_name' => ['required', 'string', 'max:150'],
            'groom_nickname' => ['nullable', 'string', 'max:80'],
            'groom_father' => ['nullable', 'string', 'max:150'],
            'groom_mother' => ['nullable', 'string', 'max:150'],
            'groom_child_order' => ['nullable', 'string', 'max:80'],
            'groom_instagram' => ['nullable', 'string', 'max:100'],
            'groom_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],

            'bride_name' => ['required', 'string', 'max:150'],
            'bride_nickname' => ['nullable', 'string', 'max:80'],
            'bride_father' => ['nullable', 'string', 'max:150'],
            'bride_mother' => ['nullable', 'string', 'max:150'],
            'bride_child_order' => ['nullable', 'string', 'max:80'],
            'bride_instagram' => ['nullable', 'string', 'max:100'],
            'bride_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }
}
