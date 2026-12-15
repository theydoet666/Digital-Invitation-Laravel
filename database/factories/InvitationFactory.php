<?php

namespace Database\Factories;

use App\Enums\InvitationStatus;
use App\Models\Template;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Invitation>
 */
class InvitationFactory extends Factory
{
    public function definition(): array
    {
        $title = fake()->firstName() . ' & ' . fake()->firstName();

        return [
            'user_id' => User::factory(),
            'template_id' => Template::factory(),
            'title' => $title,
            'slug' => Str::slug($title) . '-' . Str::lower(Str::random(5)),
            'invitation_type' => 'wedding',
            'status' => InvitationStatus::Draft,
            'published_at' => null,
            'expired_at' => null,
        ];
    }
}
