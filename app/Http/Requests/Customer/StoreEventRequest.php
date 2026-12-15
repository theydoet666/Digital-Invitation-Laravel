<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;

class StoreEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        $invitation = $this->route('invitation');

        return $this->user() !== null && $invitation !== null && $this->user()->can('update', $invitation);
    }

    public function rules(): array
    {
        return [
            'event_name' => ['required', 'string', 'max:120'],
            'event_date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i'],
            'timezone' => ['required', 'string', 'max:50'],
            'venue_name' => ['required', 'string', 'max:180'],
            'address' => ['required', 'string', 'max:500'],
            'maps_url' => ['nullable', 'url', 'max:500'],
            'description' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ];
    }
}
