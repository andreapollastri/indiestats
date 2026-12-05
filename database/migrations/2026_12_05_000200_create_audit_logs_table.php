<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The audit log: who signed in, who tried, and who changed what, from where. Readable labels are
 * kept beside the keys, so an entry still makes sense after its actor or subject is deleted.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
            // `access` (signing in and the ways of doing it) or `actions` (changes made by people).
            $table->string('log', 16)->index();
            $table->string('event', 80)->index();
            // Keys are kept as text: accounts have integer keys in some applications and UUIDs in others.
            $table->string('actor_id', 64)->nullable()->index();
            $table->string('actor_label')->nullable();
            $table->string('subject_type', 120)->nullable();
            $table->string('subject_id', 64)->nullable();
            $table->string('subject_label')->nullable();
            $table->json('properties')->nullable();
            $table->string('ip_address', 45)->nullable()->index();
            $table->string('user_agent', 512)->nullable();
            $table->timestamp('created_at')->nullable()->index();

            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
