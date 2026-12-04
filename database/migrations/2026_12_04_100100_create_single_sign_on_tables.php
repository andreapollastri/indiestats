<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sso_providers', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 64)->unique();
            $table->string('name', 120);
            $table->string('preset', 32)->default('custom');
            $table->string('issuer');
            $table->string('client_id');
            $table->text('client_secret')->nullable();
            $table->string('scopes')->default('openid profile email');
            $table->string('email_claim', 64)->default('email');
            $table->boolean('enabled')->default(true);

            // Who gets in
            $table->boolean('trust_email')->default(false);
            $table->boolean('create_users')->default(false);
            $table->json('allowed_domains')->nullable();
            $table->string('default_role', 16)->nullable();
            $table->string('role_claim', 120)->nullable();
            $table->json('role_map')->nullable();
            $table->boolean('sync_roles')->default(false);

            // How the session behaves
            $table->boolean('requires_second_factor')->default(false);
            $table->boolean('logout_at_provider')->default(false);

            $table->timestamps();
        });

        Schema::create('sso_identities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // The provider's slug: a provider configured in the environment has no row of its own.
            $table->string('provider', 64);
            $table->string('subject', 191);
            $table->string('email')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->timestamps();

            $table->unique(['provider', 'subject']);
        });

        Schema::table('app_settings', function (Blueprint $table): void {
            $table->boolean('sso_only')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('app_settings', function (Blueprint $table): void {
            $table->dropColumn('sso_only');
        });

        Schema::dropIfExists('sso_identities');
        Schema::dropIfExists('sso_providers');
    }
};
