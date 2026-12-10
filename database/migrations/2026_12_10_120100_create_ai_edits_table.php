<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
   Правки через ИИ: просьба человека, черновик, к которому она
   относится, и предложенный результат. Идут через очередь — ответ
   модели бывает дольше, чем живёт запрос браузера.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_edits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('presentation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('instruction');
            // Номер слайда; пусто — вся презентация
            $table->unsignedSmallInteger('slide_index')->nullable();
            $table->json('source');
            $table->string('status', 16)->default('pending');
            $table->json('result')->nullable();
            $table->string('error', 500)->nullable();
            $table->timestamps();

            $table->index(['presentation_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_edits');
    }
};
