<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
   Автопродление подписки: сохранённый у ЮKassa способ оплаты (сами
   реквизиты карты у нас не хранятся — только его идентификатор и
   подпись вида «Карта *4242»), флаг автопродления и учёт попыток.
   Подробности — App\Console\Commands\RenewSubscriptions.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('auto_renew')->default(false);
            $table->string('payment_method_id')->nullable();
            $table->string('payment_method_title')->nullable();
            // Письмо «завтра спишем» — чтобы не слать его дважды за период
            $table->timestamp('renew_reminded_at')->nullable();
            $table->unsignedTinyInteger('renew_attempts')->default(0);
            $table->timestamp('renew_attempted_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'auto_renew', 'payment_method_id', 'payment_method_title',
                'renew_reminded_at', 'renew_attempts', 'renew_attempted_at',
            ]);
        });
    }
};
