<?php

namespace App\Http\Requests\Customer;

use App\Services\InvitationService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateInvitationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $invitation = $this->route('invitation');

        return $this->user() !== null && $invitation !== null && $this->user()->can('update', $invitation);
    }

    public function rules(InvitationService $invitationService): array
    {
        $invitationId = $this->route('invitation')?->id;

        return [
            'title' => ['required', 'string', 'max:150'],
            'slug' => [
                'required',
                'string',
                'min:3',
                'max:100',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::notIn($invitationService->reservedSlugs()),
                Rule::unique('invitations', 'slug')->ignore($invitationId),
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
