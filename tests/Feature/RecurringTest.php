<?php

use App\Mail\SubscriptionReminder;
use App\Mail\SubscriptionRenewalFailed;
use App\Models\Payment;
use App\Models\User;
use App\Services\Billing\Billing;
use App\Services\Billing\Package;
use Illuminate\Support\Facades\Mail;

/*
   Автопродление подписки: карта сохраняется при первой оплате, за сутки
   до списания — письмо, списание за час до конца месяца, отключить
   можно в любой момент, три неудачи подряд — автопродление выключается.
*/

beforeEach(function () {
    config(['billing.provider' => 'fake', 'billing.recurring' => true]);
    Mail::fake();
});

/** Оформил «Стандарт», карта сохранена */
function subscriber(string $card = 'fake-pm'): User
{
    $user = User::factory()->create();
    Billing::make()->start($user, Package::find('standard'), '/');
    $payment = Payment::latest('id')->first();

    expect($payment->payload['save_method'] ?? false)->toBeTrue();

    Billing::make()->settle($payment->provider_payment_id, true, method: [
        'id' => $card, 'saved' => true, 'title' => 'Карта *4242',
    ]);

    return $user->refresh();
}

test('первая оплата подписки сохраняет карту и включает автопродление', function () {
    $user = subscriber();

    expect($user->auto_renew)->toBeTrue()
        ->and($user->renewsAutomatically())->toBeTrue()
        ->and($user->payment_method_title)->toBe('Карта *4242')
        ->and($user->plan_credits)->toBe(10);
});

test('за сутки до списания — одно письмо «завтра спишем»', function () {
    $user = subscriber();

    $this->travel(29)->days();
    $this->artisan('subscriptions:renew')->assertSuccessful();
    $this->travel(2)->hours();
    $this->artisan('subscriptions:renew')->assertSuccessful();

    // Письма уходят через очередь — проверяем постановку
    Mail::assertQueued(SubscriptionReminder::class, 1);
    Mail::assertQueued(SubscriptionReminder::class, fn ($mail) => $mail->hasTo($user->email));
});

test('продление списывает с карты, новый месяц — новые 10 генераций, остаток не переносится', function () {
    $user = subscriber();
    $user->spendCredit();
    $until = $user->refresh()->plan_until;

    // За полчаса до конца месяца — время списания
    $this->travelTo($until->copy()->subMinutes(30));
    $this->artisan('subscriptions:renew')->assertSuccessful();

    $user->refresh();

    expect(Payment::query()->where('user_id', $user->id)->count())->toBe(2)
        ->and(Payment::latest('id')->first()->status->value)->toBe('paid')
        ->and($user->plan_credits)->toBe(10)
        ->and($user->plan_until->equalTo($until->copy()->addDays(30)))->toBeTrue();
});

test('отключил автопродление — ничего не списываем, подписка доживает месяц', function () {
    $user = subscriber();

    $this->actingAs($user)
        ->post(route('billing.auto-renew'), ['enabled' => false])
        ->assertRedirect();

    expect($user->refresh()->auto_renew)->toBeFalse()
        ->and($user->planActive())->toBeTrue();

    $this->travel(30)->days();
    $this->artisan('subscriptions:renew')->assertSuccessful();

    expect(Payment::query()->where('user_id', $user->id)->count())->toBe(1);
    Mail::assertNotQueued(SubscriptionReminder::class);
});

test('карта отказала трижды — автопродление выключено, письмо отправлено', function () {
    $user = subscriber(card: 'fake-declined');

    $this->travelTo($user->plan_until->copy()->subMinutes(30));

    foreach (range(1, 3) as $day) {
        $this->artisan('subscriptions:renew')->assertSuccessful();
        $this->travel(1)->days();
    }

    $this->artisan('subscriptions:renew')->assertSuccessful();

    expect($user->refresh()->auto_renew)->toBeFalse()
        ->and($user->renew_attempts)->toBe(3)
        ->and(Payment::query()->where('user_id', $user->id)->where('status', 'paid')->count())->toBe(1);

    Mail::assertQueued(SubscriptionRenewalFailed::class, 1);
});

test('пока автоплатежи не включены — карту не сохраняем и ничего не списываем', function () {
    config(['billing.recurring' => false]);
    $user = User::factory()->create();

    Billing::make()->start($user, Package::find('standard'), '/');
    $payment = Payment::latest('id')->first();

    expect($payment->payload['save_method'] ?? false)->toBeFalse();

    Billing::make()->settle($payment->provider_payment_id, true, method: [
        'id' => 'fake-pm', 'saved' => true, 'title' => 'Карта *4242',
    ]);

    expect($user->refresh()->auto_renew)->toBeFalse();
});
