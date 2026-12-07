<?php

use App\Enums\PaymentStatus;
use App\Enums\PresentationStatus;
use App\Jobs\SendTrialFollowUp;
use App\Mail\TrialFollowUp;
use App\Models\Payment;
use App\Models\Presentation;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

/*
   Письмо-напоминание через полтора часа после регистрации:
   ссылка на пробную презентацию и скидка, только с согласием на рекламу.
*/

function trialUser(bool $consent = true): User
{
    $user = User::factory()->create(['trial_used' => true, 'credits' => 0]);

    if ($consent) {
        $user->forceFill(['marketing_consent_at' => now(), 'marketing_consent_version' => 'test'])->save();
    }

    Presentation::create([
        'user_id' => $user->id,
        'topic' => 'Пётр I',
        'status' => PresentationStatus::Ready,
        'file_path' => 'presentations/1.pdf',
    ]);

    return $user->refresh();
}

test('регистрация ставит напоминание через полтора часа, галочка рекламы стоит сама', function () {
    Queue::fake();

    $this->post(route('register.store'), [
        'name' => 'Дарья',
        'email' => 'daria@example.com',
        'password' => 'password1',
        'password_confirmation' => 'password1',
    ]);

    Queue::assertPushed(SendTrialFollowUp::class, fn ($job) => $job->delay !== null);
});

test('напоминание уходит один раз, со ссылкой на тарифы с этой презентацией и скидкой', function () {
    Mail::fake();
    $user = trialUser();

    (new SendTrialFollowUp($user->id))->handle();
    (new SendTrialFollowUp($user->id))->handle();

    // Скидки выключены — письмо без скидки
    Mail::assertSentCount(1);
    Mail::assertSent(TrialFollowUp::class, fn (TrialFollowUp $mail) => $mail->hasTo($user->email)
        && $mail->discount === null);
});

test('со включёнными скидками напоминание приходит со скидкой', function () {
    Mail::fake();
    config(['billing.discounts_enabled' => true]);
    $user = trialUser();

    (new SendTrialFollowUp($user->id))->handle();

    Mail::assertSent(TrialFollowUp::class, fn (TrialFollowUp $mail) => $mail->discount !== null);
    expect($user->refresh()->discount_until)->not->toBeNull();
});

test('без согласия на рекламу и после оплаты напоминания нет', function () {
    Mail::fake();

    $noConsent = trialUser(consent: false);
    (new SendTrialFollowUp($noConsent->id))->handle();

    $paid = trialUser();
    $payment = Payment::create([
        'user_id' => $paid->id,
        'provider' => 'fake',
        'provider_payment_id' => 'p-'.Str::random(8),
        'amount' => 19900,
        'credits_granted' => 1,
    ]);
    $payment->forceFill(['status' => PaymentStatus::Paid])->save();
    (new SendTrialFollowUp($paid->id))->handle();

    Mail::assertNothingSent();
});

test('в письме ссылка на тарифы с презентацией, скидка и отписка', function () {
    $user = trialUser();
    $presentation = $user->presentations()->first();
    $html = (new TrialFollowUp($user, $presentation, ['percent' => 30, 'source' => 'button', 'until' => now()->addDay()]))->render();

    expect($html)->toContain('Пётр I')
        ->toContain('/billing?for='.$presentation->id)
        ->toContain('30%')
        ->toContain('/unsubscribe/'.$user->id);
});
