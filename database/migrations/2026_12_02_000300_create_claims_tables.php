<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('claims', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('report_id')->constrained()->cascadeOnDelete();
            $table->foreignId('claimant_id')->constrained('users')->cascadeOnDelete();
            $table->string('status', 20);
            $table->text('message')->nullable();
            $table->text('decision_note')->nullable();
            $table->text('handover_code')->nullable();
            $table->unsignedTinyInteger('handover_attempts')->default(0);
            $table->timestamp('decided_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['report_id', 'claimant_id']);
            $table->index(['claimant_id', 'status']);
            $table->index(['report_id', 'status']);
        });

        Schema::create('claim_answers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('claim_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('report_verification_questions')->cascadeOnDelete();
            $table->text('answer');
            $table->unsignedTinyInteger('similarity')->default(0);
            $table->timestamps();

            $table->unique(['claim_id', 'question_id']);
        });

        Schema::create('claim_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('claim_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->text('body');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['claim_id', 'id']);
            $table->index(['claim_id', 'read_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('claim_messages');
        Schema::dropIfExists('claim_answers');
        Schema::dropIfExists('claims');
    }
};
