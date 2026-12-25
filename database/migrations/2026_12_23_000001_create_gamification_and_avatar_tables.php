<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $pointsCol = config('gamification.points_column', 'wellness_points');

        if (! Schema::hasColumn('users', $pointsCol)) {
            Schema::table('users', function (Blueprint $table) use ($pointsCol) {
                $table->unsignedInteger($pointsCol)->default(0);
            });
        }

        // Match user_id column type and signedness to the existing users.id column
        $idCol = DB::selectOne("
            SELECT LOWER(DATA_TYPE) AS data_type, LOWER(COLUMN_TYPE) AS column_type
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'users'
              AND COLUMN_NAME = 'id'
        ");

        $dataType = $idCol->data_type ?? 'bigint';
        $isUnsigned = str_contains($idCol->column_type ?? 'unsigned', 'unsigned');

        $addUserId = static function (Blueprint $table) use ($dataType, $isUnsigned) {
            return match ($dataType) {
                'tinyint' => $isUnsigned ? $table->unsignedTinyInteger('user_id') : $table->tinyInteger('user_id'),
                'smallint' => $isUnsigned ? $table->unsignedSmallInteger('user_id') : $table->smallInteger('user_id'),
                'mediumint' => $isUnsigned ? $table->unsignedMediumInteger('user_id') : $table->mediumInteger('user_id'),
                'int' => $isUnsigned ? $table->unsignedInteger('user_id') : $table->integer('user_id'),
                default => $isUnsigned ? $table->unsignedBigInteger('user_id') : $table->bigInteger('user_id'),
            };
        };

        if (! Schema::hasTable('user_avatar_items')) {
            Schema::create('user_avatar_items', function (Blueprint $table) use ($addUserId) {
                $table->id();
                $addUserId($table);
                $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
                $table->string('item_slug', 64);
                $table->unsignedInteger('points_spent')->default(0);
                $table->timestamp('unlocked_at')->nullable();
                $table->timestamps();

                $table->unique(['user_id', 'item_slug']);
            });
        }

        if (! Schema::hasTable('user_avatar_loadouts')) {
            Schema::create('user_avatar_loadouts', function (Blueprint $table) use ($addUserId) {
                $table->id();
                $addUserId($table)->unique();
                $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
                $table->string('outfit_slug', 64)->default('classic-teal');
                $table->string('headwear_slug', 64)->nullable();
                $table->string('eyewear_slug', 64)->nullable();
                $table->string('back_slug', 64)->nullable();
                $table->string('skin_tone', 16)->default('#e2b491');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('gamification_logs')) {
            Schema::create('gamification_logs', function (Blueprint $table) use ($addUserId) {
                $table->id();
                $addUserId($table);
                $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
                $table->string('event_type', 24);
                $table->string('event_key', 64);
                $table->string('period_key', 32);
                $table->unsignedInteger('points_awarded')->default(0);
                $table->json('meta')->nullable();
                $table->timestamps();

                $table->unique(['user_id', 'event_type', 'event_key', 'period_key'], 'uq_gamify_unique_period');
                $table->index(['user_id', 'period_key']);
            });
        }

        if (! Schema::hasTable('gift_redemptions')) {
            Schema::create('gift_redemptions', function (Blueprint $table) use ($addUserId) {
                $table->id();
                $addUserId($table);
                $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
                $table->string('gift_slug', 64);
                $table->string('gift_title', 120);
                $table->unsignedInteger('points_spent');
                $table->string('demo_code', 32);
                $table->timestamp('redeemed_at');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('gift_redemptions');
        Schema::dropIfExists('gamification_logs');
        Schema::dropIfExists('user_avatar_loadouts');
        Schema::dropIfExists('user_avatar_items');
    }
};