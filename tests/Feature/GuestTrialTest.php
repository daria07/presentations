<?php

use App\Enums\PresentationStatus;
use App\Jobs\PrepareQuestions;
use App\Models\Presentation;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;

/*
   Пробная презентация без регистрации: гостевой аккаунт, его пределы
   и переезд презентаций в настоящий аккаунт при регистрации и входе.
*/

beforeEach(function () {
    $this->withoutVite();
    config(['guest.enabled' => true, 'guest.per_ip_daily' => 3, 'guest.daily_cap' => 300]);
});

function guestPresentation(User $guest): Presentation
{
    return $guest->presentations()->create([
        'topic' => 'Пётр I',
        'slide_count' => 8,
        'status' => PresentationStatus::Draft,
    ]);
}

test('/try заводит гостя, впускает и ведёт к форме с темой', function () {
    // Браузер кодирует кириллицу в адресе сам, тест — нет
    $this->get('/try?topic='.rawurlencode('Пётр I'))
        ->assertRedirect(route('presentations.create'))
        ->assertCookie('guest_trial');

    // Форма подхватывает тему с лендинга
    $this->get(route('presentations.create'))
        ->assertInertia(fn (Assert $page) => $page->where('draft', 'Пётр I'));

    $guest = auth()->user();

    expect($guest)->not->toBeNull()
        ->and($guest->is_guest)->toBeTrue()
        ->and($guest->email)->toEndWith('@guest.invalid')
        ->and($guest->trial_used)->toBeFalse();
});

test('длинный текст из большого поля на лендинге доезжает до формы', function () {
    $text = str_repeat('Фотосинтез — процесс образования органических веществ. ', 20);

    $this->post('/try', ['text' => $text])->assertRedirect(route('presentations.create'));

    $this->get(route('presentations.create'))
        ->assertInertia(fn (Assert $page) => $page->where('draft', trim($text)));
});

test('гость создаёт презентацию, но оплата, скачивание и редактирование — после регистрации', function () {
    Queue::fake();
    $this->get('/try');
    $guest = auth()->user();

    $this->post(route('presentations.store'), ['topic' => 'Пётр I и его реформы', 'slide_count' => 8])
        ->assertRedirect();
    Queue::assertPushed(PrepareQuestions::class);

    $presentation = $guest->presentations()->first();
    $this->get(route('presentations.show', $presentation))->assertOk();

    $this->get('/billing')->assertRedirect(route('register'));
    $this->get(route('presentations.edit', $presentation))->assertRedirect(route('register'));
    $this->get(route('presentations.download', $presentation))->assertRedirect(route('register'));

    // А регистрация гостю открыта
    $this->get(route('register'))->assertOk();
});

test('одна пробная на браузер', function () {
    $this->withCookie('guest_trial', '1')->get('/try')->assertRedirect(route('register'));
    $this->assertGuest();
});

test('не больше трёх гостей с одного IP в сутки', function () {
    foreach (range(1, 3) as $i) {
        $this->get('/try')->assertRedirect(route('presentations.create'));
        auth()->logout();
        $this->flushSession();
    }

    $this->get('/try')->assertRedirect(route('register'));
    expect(User::query()->where('is_guest', true)->count())->toBe(3);
});

test('выключено — /try ведёт на обычную регистрацию', function () {
    config(['guest.enabled' => false]);

    $this->get('/try')->assertRedirect(route('register'));
    $this->assertGuest();
});

test('регистрация забирает презентации гостя, пробная остаётся потраченной', function () {
    $this->get('/try');
    $guest = auth()->user();
    $guest->forceFill(['trial_used' => true])->save();
    $presentation = guestPresentation($guest);

    $this->post(route('register.store'), [
        'name' => 'Дарья',
        'email' => 'daria@example.com',
        'password' => 'password1',
        'password_confirmation' => 'password1',
    ])->assertRedirect(route('presentations.show', $presentation));

    $user = User::query()->where('email', 'daria@example.com')->firstOrFail();

    expect(auth()->id())->toBe($user->id)
        ->and($user->is_guest)->toBeFalse()
        ->and($user->trial_used)->toBeTrue()
        ->and($presentation->refresh()->user_id)->toBe($user->id)
        ->and(User::query()->find($guest->id))->toBeNull();
});

test('вход в старый аккаунт тоже забирает презентации гостя', function () {
    $existing = User::factory()->create();

    $this->get('/try');
    $guest = auth()->user();
    $presentation = guestPresentation($guest);

    $this->post(route('login.store'), ['email' => $existing->email, 'password' => 'password']);

    expect(auth()->id())->toBe($existing->id)
        ->and($presentation->refresh()->user_id)->toBe($existing->id)
        ->and(User::query()->find($guest->id))->toBeNull();
});

test('гостю письма не уходят: адреса для почты у него нет', function () {
    $this->get('/try');

    expect(auth()->user()->routeNotificationFor('mail'))->toBeNull()
        ->and(User::factory()->create()->routeNotificationFor('mail'))->not->toBeNull();
});

test('старые гости удаляются вместе с презентациями, зарегистрированные — нет', function () {
    $old = User::factory()->create(['created_at' => now()->subDays(30)]);
    $old->forceFill(['is_guest' => true])->save();
    guestPresentation($old);
    $fresh = User::factory()->create();
    $fresh->forceFill(['is_guest' => true])->save();
    $real = User::factory()->create(['created_at' => now()->subDays(30)]);

    $this->artisan('guests:prune')->assertSuccessful();

    expect(User::query()->find($old->id))->toBeNull()
        ->and(User::query()->find($fresh->id))->not->toBeNull()
        ->and(User::query()->find($real->id))->not->toBeNull()
        ->and(Presentation::query()->where('user_id', $old->id)->count())->toBe(0);
});
