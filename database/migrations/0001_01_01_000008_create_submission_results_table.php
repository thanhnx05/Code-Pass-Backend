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
        Schema::create('submission_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->constrained('submissions')->cascadeOnDelete();
            $table->foreignId('test_case_id')->constrained('test_cases')->cascadeOnDelete();
            $table->string('judge0_token', 100);
            $table->text('stdout')->nullable();
            $table->text('stderr')->nullable();
            $table->text('compile_output')->nullable();
            $table->string('message')->nullable();
            $table->float('time')->nullable();
            $table->integer('memory')->nullable();
            $table->integer('status_id')->nullable();
            $table->string('status_description', 50)->nullable();
            $table->integer('score')->default(0);
            $table->boolean('passed')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('submission_results');
    }
};
