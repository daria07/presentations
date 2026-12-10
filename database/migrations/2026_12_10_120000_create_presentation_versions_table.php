<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
   История версий: перед каждой правкой структуры сохраняем прежнюю,
   чтобы правку — свою или ИИ — можно было откатить.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('presentation_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('presentation_id')->constrained()->cascadeOnDelete();
            $table->json('outline');
            $table->string('theme', 40)->nullable();
            $table->string('palette', 40)->nullable();
            // Почему сохранили: edit, ai, template, restore
            $table->string('reason', 20);
            $table->timestamp('created_at')->nullable();

            $table->index(['presentation_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('presentation_versions');
    }
};
