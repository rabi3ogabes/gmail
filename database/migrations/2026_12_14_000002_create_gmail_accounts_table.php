<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Connected Gmail accounts. One row per authorized account.
 *
 * The refresh_token column holds a Laravel-encrypted value (see the
 * GmailAccount model's `encrypted` cast). Access tokens are short-lived and
 * are NOT persisted — they are derived from the refresh token on demand and
 * cached in memory only.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gmail_accounts', function (Blueprint $table): void {
            $table->id();
            $table->string('label')->nullable();
            $table->string('email')->unique();
            $table->string('google_user_id')->nullable()->index();
            $table->string('avatar_url')->nullable();
            $table->text('refresh_token'); // encrypted at rest
            $table->json('scopes')->nullable();
            $table->string('status')->default('connected'); // connected | needs_reauth | disconnected
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gmail_accounts');
    }
};
