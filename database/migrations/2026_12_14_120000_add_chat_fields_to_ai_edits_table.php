<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
   Чат с ИИ на странице презентации: ответ ИИ — что он сделал,
   версия «до правки» — чтобы её можно было вернуть из чата,
   и отметка «очищено» — переписку прячем, но в лимите правка остаётся.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_edits', function (Blueprint $table) {
            $table->text('reply')->nullable();
            $table->foreignId('version_id')->nullable()->constrained('presentation_versions')->nullOnDelete();
            $table->timestamp('hidden_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('ai_edits', function (Blueprint $table) {
            $table->dropConstrainedForeignId('version_id');
            $table->dropColumn(['reply', 'hidden_at']);
        });
    }
};
