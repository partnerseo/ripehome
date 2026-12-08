<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chat_conversations', function (Blueprint $table) {
            $table->string('channel', 20)->default('web')->after('session_id');      // web | instagram
            $table->string('external_user_id')->nullable()->after('channel');        // Instagram-scoped ID (IGSID)
            $table->string('external_username')->nullable()->after('external_user_id');
            $table->timestamp('last_user_message_at')->nullable();                   // 24 saat mesajlaşma penceresi için

            $table->index(['channel', 'external_user_id']);
        });

        Schema::table('chat_messages', function (Blueprint $table) {
            $table->string('external_id')->nullable()->unique()->after('content');   // Instagram mesaj ID (tekrarları önler)
        });

        Schema::create('instagram_rules', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('keywords');                       // virgülle ayrılmış; boşsa tüm yorumlar
            $table->string('match_type', 20)->default('contains'); // contains | exact
            $table->string('media_id')->nullable();         // boşsa tüm gönderiler
            $table->text('public_reply')->nullable();       // her satır bir varyant, rastgele seçilir
            $table->text('dm_text')->nullable();            // boşsa yapay zeka yazar
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('order')->default(0);
            $table->unsignedInteger('trigger_count')->default(0);
            $table->timestamps();
        });

        Schema::create('instagram_comments', function (Blueprint $table) {
            $table->id();
            $table->string('comment_id')->unique();
            $table->string('media_id')->nullable();
            $table->string('from_id')->nullable();
            $table->string('username')->nullable();
            $table->text('text')->nullable();
            $table->foreignId('instagram_rule_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20)->default('ignored'); // ignored | replied | failed
            $table->text('error')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('instagram_comments');
        Schema::dropIfExists('instagram_rules');

        Schema::table('chat_messages', function (Blueprint $table) {
            $table->dropUnique(['external_id']);
            $table->dropColumn('external_id');
        });

        Schema::table('chat_conversations', function (Blueprint $table) {
            $table->dropIndex(['channel', 'external_user_id']);
            $table->dropColumn(['channel', 'external_user_id', 'external_username', 'last_user_message_at']);
        });
    }
};
