<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
   Сегмент: школьник, студент, учитель или другое. Размечает ИИ по теме
   и ответам на уточнения (php artisan segments:classify); у человека —
   самый частый сегмент его презентаций. Нужен для метрик: кто платит.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('presentations', function (Blueprint $table) {
            $table->string('segment', 20)->nullable()->index();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('segment', 20)->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('presentations', fn (Blueprint $table) => $table->dropColumn('segment'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('segment'));
    }
};
