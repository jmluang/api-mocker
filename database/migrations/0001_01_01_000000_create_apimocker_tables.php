<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('apimocker_scenarios', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->json('tags')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('apimocker_scenario_steps', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('scenario_id')->constrained('apimocker_scenarios')->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('name');
            $table->string('http_method', 12);
            $table->string('http_uri');
            $table->json('request_headers')->nullable();
            $table->json('request_payload')->nullable();
            $table->json('assertions')->nullable();
            $table->json('extractions')->nullable();
            $table->boolean('is_optional')->default(false);
            $table->timestamps();
        });

        Schema::create('apimocker_scene_variables', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('scenario_id')->constrained('apimocker_scenarios')->cascadeOnDelete();
            $table->string('step_key');
            $table->string('variable_key');
            $table->string('expression');
            $table->timestamps();
        });

        Schema::create('apimocker_run_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('scenario_id')->constrained('apimocker_scenarios');
            $table->uuid('run_uuid');
            $table->string('status')->default('pending');
            $table->json('meta')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });

        Schema::create('apimocker_run_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('run_history_id')->constrained('apimocker_run_histories')->cascadeOnDelete();
            $table->unsignedInteger('step_number');
            $table->string('level')->default('info');
            $table->text('message');
            $table->json('context')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('apimocker_run_logs');
        Schema::dropIfExists('apimocker_run_histories');
        Schema::dropIfExists('apimocker_scene_variables');
        Schema::dropIfExists('apimocker_scenario_steps');
        Schema::dropIfExists('apimocker_scenarios');
    }
};
