<?php

namespace App\Http\Requests\Customer;

use App\Services\InvitationService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInvitationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isCustomer() ?? false;
    }

    public function rules(InvitationService $invitationService): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'slug' => [
                'required',
                'string',
                'min:3',
                'max:100',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::notIn($invitationService->reservedSlugs()),
                Rule::unique('invitations', 'slug'),
            ],
            'template_id' => ['required', 'integer', 'exists:templates,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'slug.regex' => 'Slug hanya boleh berisi huruf kecil, angka, dan tanda hubung (-).',
            'slug.not_in' => 'Slug tersebut merupakan alamat sistem yang tidak dapat digunakan.',
        ];
    }
}
