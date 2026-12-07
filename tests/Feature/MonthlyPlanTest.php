<?php

use App\Models\Payment;
use App\Models\User;
use App\Services\Billing\Billing;
use App\Services\Billing\Package;

/*
   Месячные тарифы «Стандарт» и «Профессиональный»: генерации на 30 дней,
   неиспользованные не переносятся; разовые генерации не сгорают.
*/

beforeEach(function () {
    config(['billing.provider' => 'fake']);
});

function payFor(User $user, string $package): void
{
    Billing::make()->start($user, Package::find($package), '/');
    Billing::make()->settle(Payment::latest('id')->first()->provider_payment_id, true);
    $user->refresh();
}

test('«Стандарт» — 10 генераций на 30 дней, «Профессиональный» — 40', function () {
    $standard = User::factory()->create();
    payFor($standard, 'standard');

    $pro = User::factory()->create();
    payFor($pro, 'pro');

    expect($standard->plan)->toBe('standard')
        ->and($standard->balance())->toBe(10)
        ->and((int) round(now()->diffInDays($standard->plan_until)))->toBe(30)
        ->and($pro->balance())->toBe(40)
        ->and(Package::find('standard')->amount)->toBe(49900)
        ->and(Package::find('pro')->amount)->toBe(99900);
});

test('разовая покупка — одна генерация, без срока', function () {
    $user = User::factory()->create();
    payFor($user, 'single');

    expect($user->credits)->toBe(1)
        ->and($user->plan)->toBeNull();
});

test('сначала тратятся генерации тарифа, потом разовые', function () {
    $user = User::factory()->create();
    $user->forceFill(['trial_used' => true, 'credits' => 1])->save();
    payFor($user, 'standard');

    expect($user->spendCredit())->toBe('plan')
        ->and($user->refresh()->plan_credits)->toBe(9)
        ->and($user->credits)->toBe(1);

    // Сбой генерации возвращает тарифную
    $user->refundCredit('plan');

    expect($user->refresh()->plan_credits)->toBe(10);
});

test('через месяц неиспользованные генерации тарифа сгорают, разовые остаются', function () {
    $user = User::factory()->create();
    $user->forceFill(['trial_used' => true, 'credits' => 2])->save();
    payFor($user, 'standard');

    $this->travel(31)->days();
    $user->refresh();

    expect($user->planActive())->toBeFalse()
        ->and($user->balance())->toBe(2)
        ->and($user->spendCredit())->toBe('credit');

    // Новая оплата — новый месяц с сегодняшнего дня, старый остаток не переносится
    payFor($user, 'standard');

    expect($user->plan_credits)->toBe(10)
        ->and((int) round(now()->diffInDays($user->plan_until)))->toBe(30);
});

test('оплата до конца месяца продлевает тариф ещё на 30 дней и добавляет генерации', function () {
    $user = User::factory()->create();
    payFor($user, 'standard');

    $this->travel(10)->days();
    payFor($user, 'standard');

    expect($user->plan_credits)->toBe(20)
        ->and((int) round(now()->diffInDays($user->plan_until)))->toBe(50);
});
