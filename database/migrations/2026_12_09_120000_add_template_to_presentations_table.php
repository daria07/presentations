<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
   Шаблон презентации (config/deck.php → templates). Пусто — шаблона нет:
   старые презентации и те, где оформление собрали вручную.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('presentations', function (Blueprint $table) {
            $table->string('template', 40)->nullable()->after('palette');
        });
    }

    public function down(): void
    {
        Schema::table('presentations', function (Blueprint $table) {
            $table->dropColumn('template');
        });
    }
};
