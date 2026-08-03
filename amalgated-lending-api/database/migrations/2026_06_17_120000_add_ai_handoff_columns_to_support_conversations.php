<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('support_conversations', function (Blueprint $table) {
            if (! Schema::hasColumn('support_conversations', 'ai_enabled')) {
                $table->boolean('ai_enabled')->default(true)->after('mode');
            }
            if (! Schema::hasColumn('support_conversations', 'support_agent_replied')) {
                $table->boolean('support_agent_replied')->default(false)->after('ai_enabled');
            }
            if (! Schema::hasColumn('support_conversations', 'human_assisted_at')) {
                $table->timestamp('human_assisted_at')->nullable()->after('support_agent_replied');
            }
        });
    }

    public function down(): void
    {
        Schema::table('support_conversations', function (Blueprint $table) {
            $cols = ['ai_enabled', 'support_agent_replied', 'human_assisted_at'];
            foreach ($cols as $col) {
                if (Schema::hasColumn('support_conversations', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
