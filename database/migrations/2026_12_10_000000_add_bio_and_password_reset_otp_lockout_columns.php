<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('bio')->nullable()->after('avatar');
        });

        Schema::table('password_reset_tokens', function (Blueprint $table) {
            $table->unsignedTinyInteger('otp_attempts')->default(0);
            $table->timestamp('locked_until')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('password_reset_tokens', function (Blueprint $table) {
            $table->dropColumn(['otp_attempts', 'locked_until']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('bio');
        });
    }
};
