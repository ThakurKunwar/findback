<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->timestamp('suspended_at')->nullable()->after('role');
            $table->string('suspension_reason')->nullable()->after('suspended_at');
        });

        Schema::create('settings', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 80)->unique();
            $table->string('value', 255);
            $table->timestamps();
        });

        Schema::table('reports', function (Blueprint $table): void {
            $table->boolean('needs_review')->default(false)->index();
            $table->json('risk_flags')->nullable();
        });

        Schema::table('claims', function (Blueprint $table): void {
            $table->unsignedTinyInteger('risk_score')->default(0);
            $table->string('risk_level', 10)->default('low')->index();
            $table->json('risk_reasons')->nullable();
        });

        Schema::table('report_matches', function (Blueprint $table): void {
            $table->string('dismiss_reason', 30)->nullable();
            $table->json('conflicts')->nullable();
            $table->boolean('needs_review')->default(false)->index();
            $table->timestamp('reviewed_at')->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->string('review_outcome', 20)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('report_matches', function (Blueprint $table): void {
            $table->dropColumn(['dismiss_reason', 'conflicts', 'needs_review', 'reviewed_at', 'reviewed_by', 'review_outcome']);
        });
        Schema::table('claims', function (Blueprint $table): void {
            $table->dropColumn(['risk_score', 'risk_level', 'risk_reasons']);
        });
        Schema::table('reports', function (Blueprint $table): void {
            $table->dropColumn(['needs_review', 'risk_flags']);
        });
        Schema::dropIfExists('settings');
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['suspended_at', 'suspension_reason']);
        });
    }
};
