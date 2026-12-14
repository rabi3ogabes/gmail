<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\AccountStatus;
use App\Models\GmailAccount;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<GmailAccount>
 */
class GmailAccountFactory extends Factory
{
    protected $model = GmailAccount::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'label' => null,
            'email' => $this->faker->unique()->safeEmail(),
            'google_user_id' => (string) $this->faker->randomNumber(9),
            'avatar_url' => null,
            'refresh_token' => '1//'.Str::random(40),
            'scopes' => [
                'https://www.googleapis.com/auth/gmail.readonly',
                'https://www.googleapis.com/auth/gmail.send',
            ],
            'status' => AccountStatus::Connected,
            'last_synced_at' => now(),
        ];
    }

    public function needsReauth(): self
    {
        return $this->state(fn (): array => ['status' => AccountStatus::NeedsReauth]);
    }

    public function disconnected(): self
    {
        return $this->state(fn (): array => ['status' => AccountStatus::Disconnected]);
    }
}
