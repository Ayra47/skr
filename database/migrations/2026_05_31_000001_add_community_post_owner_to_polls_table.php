<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('polls', function (Blueprint $table): void {
            $table->uuid('community_post_id')->nullable()->after('feed_post_id');
        });

        DB::statement('ALTER TABLE polls ALTER COLUMN feed_post_id DROP NOT NULL');

        Schema::table('polls', function (Blueprint $table): void {
            $table->foreign('community_post_id')->references('id')->on('community_posts')->cascadeOnDelete();
            $table->unique('community_post_id');
        });

        DB::statement(<<<'SQL'
            ALTER TABLE polls
            ADD CONSTRAINT polls_exactly_one_owner_check
            CHECK (
                (feed_post_id IS NOT NULL AND community_post_id IS NULL)
                OR (feed_post_id IS NULL AND community_post_id IS NOT NULL)
            )
        SQL);
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE polls DROP CONSTRAINT IF EXISTS polls_exactly_one_owner_check');

        Schema::table('polls', function (Blueprint $table): void {
            $table->dropForeign(['community_post_id']);
            $table->dropUnique(['community_post_id']);
        });

        DB::table('polls')->whereNotNull('community_post_id')->delete();

        Schema::table('polls', function (Blueprint $table): void {
            $table->dropColumn('community_post_id');
        });

        DB::statement('ALTER TABLE polls ALTER COLUMN feed_post_id SET NOT NULL');
    }
};
