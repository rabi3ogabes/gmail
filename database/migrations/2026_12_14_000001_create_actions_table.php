<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Audit log. Records every meaningful action taken in the system:
 * who did it, which Gmail account it concerned, what happened, and when.
 * Used across all phases for traceability. Never stores tokens or secrets.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('actions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOndelete();
            $table->unsignedBigInteger('account_id')->nullable();
            $table->string('action');
            $table->json('meta')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->index('action');
            $table->index('account_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('actions');
    }
};
