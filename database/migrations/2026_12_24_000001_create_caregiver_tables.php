<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('dependents', function (Blueprint $table) {
            $table->id();
            $table->uuid('multiple_birth_group')->nullable()->index();
            $table->string('full_name')->nullable();
            $table->string('temporary_label', 64)->nullable();
            $table->string('nickname', 64)->nullable();
            $table->string('sex', 16)->default('unknown');
            $table->date('date_of_birth');
            $table->time('birth_time')->nullable();
            $table->unsignedTinyInteger('birth_order')->nullable();
            $table->unsignedTinyInteger('gestational_age_weeks')->nullable();
            $table->unsignedSmallInteger('birth_weight_grams')->nullable();
            $table->string('national_id', 64)->nullable()->unique();
            $table->string('hospital_mrn', 64)->nullable();
            $table->string('badge_color', 16)->default('#2563eb');
            $table->text('allergies')->nullable();
            $table->text('notes')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('caregiver_dependent', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('dependent_id')->constrained()->cascadeOnDelete();
            $table->string('relationship', 32)->default('parent');
            $table->string('access_level', 24)->default('owner');
            $table->boolean('is_primary')->default(false);
            $table->timestamps();

            $table->unique(['user_id', 'dependent_id']);
        });

        Schema::create('care_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dependent_id')->constrained()->cascadeOnDelete();
            $table->foreignId('recorded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 24);
            $table->timestamp('recorded_at')->index();
            $table->decimal('value_numeric', 8, 2)->nullable();
            $table->string('unit', 16)->nullable();
            $table->json('payload')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['dependent_id', 'type', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('care_logs');
        Schema::dropIfExists('caregiver_dependent');
        Schema::dropIfExists('dependents');
    }
};