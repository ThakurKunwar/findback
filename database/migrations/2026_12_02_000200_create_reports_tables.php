<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 10);
            $table->string('status', 30);
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->foreignId('location_id')->constrained()->restrictOnDelete();
            $table->string('title', 120);
            $table->string('slug', 160);
            $table->text('description');
            $table->string('color', 40)->nullable();
            $table->string('brand', 80)->nullable();
            $table->string('location_hint', 160)->nullable();
            $table->date('occurred_on');
            $table->unsignedInteger('flags_count')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->index(['type', 'status', 'category_id']);
            $table->index(['status', 'occurred_on']);
            $table->index('location_id');
            $table->index('user_id');
        });

        if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb', 'pgsql'], true)) {
            Schema::table('reports', function (Blueprint $table): void {
                $table->fullText(['title', 'description']);
            });
        }

        Schema::create('report_media', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('report_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->unsignedInteger('size_bytes');
            $table->unsignedSmallInteger('width');
            $table->unsignedSmallInteger('height');
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            $table->index(['report_id', 'position']);
        });

        // Private. Never selected for anyone except the report owner and the
        // claim comparison screen.
        Schema::create('report_verification_questions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('report_id')->constrained()->cascadeOnDelete();
            $table->string('prompt', 160);
            $table->text('answer');
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            $table->index(['report_id', 'position']);
        });

        Schema::create('report_flags', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('report_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('reason', 30);
            $table->text('details')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['report_id', 'user_id']);
            $table->index('resolved_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_flags');
        Schema::dropIfExists('report_verification_questions');
        Schema::dropIfExists('report_media');
        Schema::dropIfExists('reports');
    }
};
