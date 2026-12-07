<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
   Месячные тарифы «Стандарт» и «Профессиональный»: генерации на 30 дней,
   неиспользованные не переносятся. Хранятся отдельно от credits —
   разовых генераций, которые не сгорают. Подробности — User::grantPlan.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('plan', 20)->nullable();
            $table->timestamp('plan_until')->nullable();
            $table->unsignedInteger('plan_credits')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['plan', 'plan_until', 'plan_credits']);
        });
    }
};
