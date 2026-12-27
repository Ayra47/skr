<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->string('client_message_id', 100)->nullable();
            $table->index(['conversation_id', 'sender_id', 'client_message_id'], 'messages_client_message_lookup_idx');
        });

        DB::statement('ALTER TABLE messages ALTER COLUMN encrypted_payload DROP NOT NULL');
        DB::statement('ALTER TABLE message_edits ALTER COLUMN encrypted_payload DROP NOT NULL');
        DB::statement("ALTER TABLE user_keys ALTER COLUMN storage_preference SET DEFAULT 'device'");

        DB::table('user_keys')
            ->where('storage_preference', 'server')
            ->update(['storage_preference' => 'device']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('messages')
            ->whereNull('encrypted_payload')
            ->update(['encrypted_payload' => '']);
        DB::table('message_edits')
            ->whereNull('encrypted_payload')
            ->update(['encrypted_payload' => '']);

        DB::statement('ALTER TABLE messages ALTER COLUMN encrypted_payload SET NOT NULL');
        DB::statement('ALTER TABLE message_edits ALTER COLUMN encrypted_payload SET NOT NULL');
        DB::statement("ALTER TABLE user_keys ALTER COLUMN storage_preference SET DEFAULT 'server'");

        Schema::table('messages', function (Blueprint $table) {
            $table->dropIndex('messages_client_message_lookup_idx');
            $table->dropColumn('client_message_id');
        });
    }
};
