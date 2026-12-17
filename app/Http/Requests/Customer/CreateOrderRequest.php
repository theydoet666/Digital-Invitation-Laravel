<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isCustomer() ?? false;
    }

    public function rules(): array
    {
        return [
            'invitation_id' => [
                'required',
                'integer',
                Rule::exists('invitations', 'id')
                    ->where('user_id', $this->user()->id)
                    ->whereNull('deleted_at'),
            ],
            'package_id' => [
                'required',
                'integer',
                Rule::exists('packages', 'id')->where('status', 'active'),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'invitation_id.exists' => 'Undangan tidak ditemukan atau bukan milik Anda.',
            'package_id.exists' => 'Paket tidak ditemukan atau tidak aktif.',
        ];
    }
}
