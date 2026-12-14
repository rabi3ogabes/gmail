<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AccountStatus;
use Database\Factories\GmailAccountFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A connected Gmail account.
 *
 * @property string $refresh_token Decrypted automatically via the `encrypted` cast.
 */
class GmailAccount extends Model
{
    /** @use HasFactory<GmailAccountFactory> */
    use HasFactory;

    use SoftDeletes;

    protected $fillable = [
        'label',
        'email',
        'google_user_id',
        'avatar_url',
        'refresh_token',
        'scopes',
        'status',
        'unread_count',
        'last_error',
        'last_synced_at',
    ];

    /**
     * Never expose the stored token when serializing the model.
     *
     * @var list<string>
     */
    protected $hidden = [
        'refresh_token',
    ];

    protected function casts(): array
    {
        return [
            'refresh_token' => 'encrypted',
            'scopes' => 'array',
            'status' => AccountStatus::class,
            'last_synced_at' => 'datetime',
        ];
    }

    public function isConnected(): bool
    {
        return $this->status === AccountStatus::Connected;
    }

    public function markNeedsReauth(): void
    {
        $this->forceFill(['status' => AccountStatus::NeedsReauth])->save();
    }

    public function displayName(): string
    {
        return $this->label ?: $this->email;
    }
}
