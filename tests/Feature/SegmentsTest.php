<?php

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\Presentation;
use App\Models\User;
use App\Support\Segments;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

/*
   Сегменты для метрик: ИИ размечает презентации по теме и ответам,
   человек получает самый частый сегмент, метрики показывают, кто платит.
*/

beforeEach(function () {
    $this->withoutVite();
    config([
        'admin.emails' => ['boss@example.com'],
        'services.anthropic' => [
            'key' => 'k', 'base_url' => 'https://gw.test', 'model' => 'claude-x',
            'price_input' => 1, 'price_output' => 1,
        ],
    ]);
    $this->admin = User::factory()->create(['email' => 'boss@example.com']);
});

function segmentedUser(array $topics, int $paid = 0): User
{
    $user = User::factory()->create();

    foreach ($topics as $topic) {
        Presentation::create([
            'user_id' => $user->id,
            'topic' => $topic,
            'clarifications' => [['key' => 'audience', 'question' => 'Для кого презентация?', 'options' => [], 'answer' => '8–9 класс']],
        ]);
    }

    if ($paid > 0) {
        $payment = Payment::create([
            'user_id' => $user->id, 'provider' => 'fake', 'provider_payment_id' => 'p-'.Str::random(8),
            'amount' => $paid, 'credits_granted' => 1,
        ]);
        $payment->forceFill(['status' => PaymentStatus::Paid])->save();
    }

    return $user;
}

test('сегмент человека — самый частый, при равенстве учитель', function () {
    expect(Segments::forUser(['school', 'school', 'teacher']))->toBe('school')
        ->and(Segments::forUser(['school', 'teacher']))->toBe('teacher')
        ->and(Segments::forUser([null, 'bogus']))->toBeNull()
        ->and(Segments::label(null))->toBe('Не размечен');
});

test('команда размечает презентации и людей, метрики считают платящих по сегментам', function () {
    $teacher = segmentedUser(['Урок по фотосинтезу для 6 класса', 'Классный час про безопасность'], 129000);
    $pupil = segmentedUser(['Пётр I — доклад']);

    Http::fake(['gw.test/*' => function (Request $request) {
        $items = json_decode($request['messages'][0]['content'], true);

        return Http::response([
            'model' => 'claude-x',
            'stop_reason' => 'tool_use',
            'usage' => ['input_tokens' => 10, 'output_tokens' => 10],
            'content' => [['type' => 'tool_use', 'name' => 'segments', 'input' => ['items' => array_map(fn ($i) => [
                'id' => $i['id'],
                'segment' => str_contains($i['topic'], 'Урок') || str_contains($i['topic'], 'Классный') ? 'teacher' : 'school',
            ], $items)]]],
        ]);
    }]);

    $this->artisan('segments:classify')->assertSuccessful();

    expect($teacher->refresh()->segment)->toBe('teacher')
        ->and($pupil->refresh()->segment)->toBe('school');

    $this->actingAs($this->admin)->get('/admin/metrics')
        ->assertInertia(fn (Assert $page) => $page
            ->where('segments.0.key', 'school')
            ->where('segments.0.users', 1)
            ->where('segments.0.paying', 0)
            ->where('segments.1.key', 'teacher')
            ->where('segments.1.paying', 1)
            ->where('segments.1.revenue', 129000));

    // Повторный запуск не трогает размеченное и не зовёт ИИ
    $calls = Http::recorded()->count();
    $this->artisan('segments:classify')->assertSuccessful();

    expect(Http::recorded()->count())->toBe($calls);
});

test('выгрузка презентаций с сегментом и оплатами', function () {
    $user = segmentedUser(['Урок по фотосинтезу'], 69900);
    Presentation::query()->where('user_id', $user->id)->update(['segment' => 'teacher']);
    $user->forceFill(['segment' => 'teacher'])->save();

    $csv = $this->actingAs($this->admin)
        ->get('/admin/metrics/presentations-export')
        ->assertOk()
        ->streamedContent();

    expect($csv)
        ->toContain('Урок по фотосинтезу')
        ->toContain('Для кого презентация? — 8–9 класс')
        ->toContain('Учитель')
        ->toContain(';699;');
});

test('посторонний выгрузку презентаций не получает', function () {
    $this->actingAs(User::factory()->create())
        ->get('/admin/metrics/presentations-export')
        // Админка для посторонних не существует — как и остальные её страницы
        ->assertNotFound();
});
