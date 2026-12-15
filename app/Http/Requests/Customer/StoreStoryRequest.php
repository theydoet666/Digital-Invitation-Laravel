<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;

class StoreStoryRequest extends FormRequest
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
            'story_date' => ['nullable', 'string', 'max:50'],
            'description' => ['required', 'string', 'max:1500'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ];
    }
}
