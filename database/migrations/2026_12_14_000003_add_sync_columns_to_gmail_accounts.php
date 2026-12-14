<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gmail_accounts', function (Blueprint $table): void {
            $table->unsignedInteger('unread_count')->nullable()->after('status');
            $table->string('last_error')->nullable()->after('unread_count');
        });
    }

    public function down(): void
    {
        Schema::table('gmail_accounts', function (Blueprint $table): void {
            $table->dropColumn(['unread_count', 'last_error']);
        });
    }
};
