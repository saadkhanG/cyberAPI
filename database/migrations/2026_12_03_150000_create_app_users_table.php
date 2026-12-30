<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Mobile app users (signed in through Firebase). Kept apart from the CMS admins in `users`.
        Schema::create('app_users', function (Blueprint $table) {
            $table->id();
            $table->string('firebase_uid', 128)->unique();
            $table->string('name')->nullable();
            $table->string('email')->nullable()->index();
            $table->string('phone', 32)->nullable();
            $table->string('avatar_url', 2048)->nullable();
            $table->string('provider', 50)->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_users');
    }
};
