<?php

namespace Database\Factories;

use App\Models\Invitation;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Invitation>
 */
class InvitationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $groom = fake()->firstNameMale();
        $bride = fake()->firstNameFemale();
        $title = "Pernikahan {$groom} & {$bride}";

        return [
            'slug' => Str::slug($title).'-'.fake()->unique()->numberBetween(100, 9999),
            'custom_domain' => null,
            'package_tier' => 'signature',
            'theme_id' => 'adat-kutai-v1',
            'theme_options' => [
                'accent_color' => '#C9A227',
                'motif' => 'ukiran-kutai',
            ],
            'status' => 'preview',
            'photo_mode' => true,
            'guest_lock_enabled' => false,
            'title' => $title,
            'couple_or_host' => [
                'groom_nickname' => $groom,
                'groom_fullname' => "{$groom} Pratama",
                'groom_parents' => 'Putra dari Bapak H. Ahmad & Ibu Hj. Siti',
                'bride_nickname' => $bride,
                'bride_fullname' => "{$bride} Putri",
                'bride_parents' => 'Putri dari Bapak Budi Santoso & Ibu Rahmawati',
                'opening_text' => 'Dengan memohon rahmat dan ridho Allah SWT, kami mengundang Bapak/Ibu/Saudara/i.',
                'love_story' => [],
            ],
            'media_assets' => [
                'og_image' => null,
                'audio' => null,
                'gallery' => [],
                'illustrations' => [],
            ],
            'client_dashboard_token' => Str::random(64),
            'google_sheet_webhook_url' => null,
            'expires_at' => now()->addYear(),
        ];
    }

    /**
     * Indicate that the invitation is published.
     */
    public function published(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'published',
        ]);
    }
}
