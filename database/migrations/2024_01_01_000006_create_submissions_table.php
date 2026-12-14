<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('problem_id')->constrained()->cascadeOnDelete();
            $table->string('language', 32);
            $table->longText('code');
            $table->string('status', 32)->default('Pending'); // Pending, Judging, AC, WA, TLE, RTE, CE
            $table->unsignedInteger('runtime_ms')->nullable();
            $table->unsignedInteger('memory_kb')->nullable();
            $table->longText('output')->nullable();
            $table->longText('error_message')->nullable();
            $table->timestamp('judged_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('submissions');
    }
};
