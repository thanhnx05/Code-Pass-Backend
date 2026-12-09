<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('assignment_id')->constrained('assignments')->cascadeOnDelete();
            $table->longText('source_code');
            $table->integer('language_id');
            $table->integer('total_score')->default(0);
            $table->integer('passed_count')->default(0);
            $table->integer('total_count')->default(0);
            $table->enum('overall_status', [
                'pending',
                'running',
                'accepted',
                'wrong_answer',
                'partial',
                'error',
            ])->default('pending');
            $table->timestamp('submitted_at');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'assignment_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('submissions');
    }
};
