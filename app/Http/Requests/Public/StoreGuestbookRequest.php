<?php

namespace App\Http\Requests\Public;

use Illuminate\Foundation\Http\FormRequest;

class StoreGuestbookRequest extends FormRequest
{
    protected $errorBag = 'guestbook';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'guest_name' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:1000'],
            'guest_token' => ['nullable', 'string', 'max:64'],
            'website' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'guest_name.required' => 'Nama tamu wajib diisi.',
            'guest_name.max' => 'Nama tamu maksimal 150 karakter.',
            'message.required' => 'Ucapan wajib diisi.',
            'message.max' => 'Ucapan maksimal 1000 karakter.',
            'guest_token.max' => 'Token tamu tidak valid.',
            'website.prohibited' => 'Permintaan ditolak karena terdeteksi sebagai spam.',
        ];
    }
}
