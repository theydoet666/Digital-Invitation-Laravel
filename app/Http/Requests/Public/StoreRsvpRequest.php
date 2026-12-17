<?php

namespace App\Http\Requests\Public;

use App\Enums\AttendanceStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRsvpRequest extends FormRequest
{
    protected $errorBag = 'rsvp';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isAttending = $this->input('attendance_status') === AttendanceStatus::Attending->value;

        return [
            'guest_name' => ['required', 'string', 'max:150'],
            'attendance_status' => ['required', Rule::enum(AttendanceStatus::class)],
            'guest_count' => $isAttending
                ? ['required', 'integer', 'min:1', 'max:10']
                : ['nullable', 'integer', 'min:0', 'max:10'],
            'message' => ['nullable', 'string', 'max:1000'],
            'guest_token' => ['nullable', 'string', 'max:64'],
            'website' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'guest_name.required' => 'Nama tamu wajib diisi.',
            'guest_name.max' => 'Nama tamu maksimal 150 karakter.',
            'attendance_status.required' => 'Pilih status kehadiran.',
            'attendance_status.enum' => 'Status kehadiran tidak valid.',
            'guest_count.required' => 'Jumlah orang wajib diisi jika Anda hadir.',
            'guest_count.integer' => 'Jumlah orang harus berupa angka.',
            'guest_count.min' => 'Jumlah orang tidak valid.',
            'guest_count.max' => 'Jumlah orang maksimal 10.',
            'message.max' => 'Pesan maksimal 1000 karakter.',
            'guest_token.max' => 'Token tamu tidak valid.',
            'website.prohibited' => 'Permintaan ditolak karena terdeteksi sebagai spam.',
        ];
    }
}
