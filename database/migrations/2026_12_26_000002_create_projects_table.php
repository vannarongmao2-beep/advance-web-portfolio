<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('key', 10)->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedInteger('team_size')->default(1);
            $table->unsignedInteger('duration_weeks')->default(4);
            $table->string('criticality')->default('medium');
            $table->boolean('is_external_customer')->default(false);
            $table->boolean('has_formal_contract')->default(false);
            $table->string('suggested_profile')->default('standard');
            $table->string('profile')->default('standard');
            $table->string('suggestion_reason')->nullable();
            $table->string('status')->default('draft');
            $table->unsignedInteger('wip_todo')->default(4);
            $table->unsignedInteger('wip_in_progress')->default(3);
            $table->unsignedInteger('wip_review')->default(3);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('project_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role')->nullable();
            $table->timestamps();

            $table->unique(['project_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_user');
        Schema::dropIfExists('projects');
    }
};
