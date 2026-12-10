<?php

use App\Enums\PresentationStatus;
use App\Jobs\EditWithAi;
use App\Jobs\RenderPresentation;
use App\Models\AiEdit;
use App\Models\Presentation;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

/*
   Правки через ИИ и история версий.
*/

beforeEach(function () {
    config(['services.anthropic' => [
        'key' => 'k', 'base_url' => 'https://gw.test', 'model' => 'claude-x',
        'price_input' => 1, 'price_output' => 1,
    ]]);
});

function editReply(array $input): Closure
{
    return fn (Request $request) => Http::response([
        'model' => 'claude-x',
        'stop_reason' => 'tool_use',
        'usage' => ['input_tokens' => 10, 'output_tokens' => 10],
        'content' => [['type' => 'tool_use', 'name' => $request['tools'][0]['name'], 'input' => $input]],
    ]);
}

function editableDeck(): Presentation
{
    $presentation = Presentation::create([
        'user_id' => User::factory()->create()->id,
        'topic' => 'Пётр I',
        'title' => 'Пётр I',
        'outline' => ['title' => 'Пётр I', 'slides' => [
            ['layout' => 'title', 'heading' => 'Пётр I', 'variant' => 'split',
                'image' => ['path' => 'presentations/1/images/cover.jpg', 'side' => 'cover']],
            ['layout' => 'bullets', 'heading' => 'Реформы', 'variant' => 'cards', 'marker' => 'dot', 'bullets' => [
                ['title' => 'Армия', 'text' => 'Рекрутская повинность.', 'icon' => null],
                ['title' => 'Флот', 'text' => 'Балтийский флот.', 'icon' => null],
                ['title' => 'Сенат', 'text' => 'Высший орган управления.', 'icon' => null],
            ]],
            ['layout' => 'closing', 'heading' => 'Итоги'],
            ['layout' => 'sources', 'heading' => 'Источники', 'sources' => [['title' => 'Вики', 'url' => 'https://ru.wikipedia.org/wiki/X']]],
        ]],
    ]);
    $presentation->forceFill(['status' => PresentationStatus::Ready, 'unlocked_at' => now()])->save();

    return $presentation;
}

function draftOf(Presentation $presentation): array
{
    return [
        'title' => $presentation->outline['title'],
        'subtitle' => null,
        'slides' => $presentation->outline['slides'],
    ];
}

test('правка всей презентации: картинки и оформление остаются, источники на месте', function () {
    Http::fake(['gw.test/*' => editReply(['title' => 'Пётр Великий', 'slides' => [
        ['source' => 0, 'layout' => 'title', 'heading' => 'Пётр Великий', 'notes' => ''],
        ['source' => 1, 'layout' => 'bullets', 'heading' => 'Реформы коротко', 'notes' => '', 'bullets' => [
            ['title' => 'Армия', 'text' => 'Рекруты.', 'icon' => 'none'],
            ['title' => 'Флот', 'text' => 'Флот.', 'icon' => 'none'],
            ['title' => 'Сенат', 'text' => 'Сенат.', 'icon' => 'none'],
        ]],
        ['source' => -1, 'layout' => 'bullets', 'heading' => 'Новый слайд', 'notes' => '', 'bullets' => [
            ['title' => 'a', 'text' => 'b', 'icon' => 'none'],
        ]],
        ['source' => 2, 'layout' => 'closing', 'heading' => 'Итоги', 'notes' => ''],
    ]])]);

    $presentation = editableDeck();
    $edit = $presentation->aiEdits()->create([
        'user_id' => $presentation->user_id,
        'instruction' => 'сделай короче',
        'source' => draftOf($presentation),
        'status' => AiEdit::PENDING,
    ]);

    (new EditWithAi($edit))->handle();

    $result = $edit->refresh()->result;
    $slides = $result['slides'];

    expect($edit->status)->toBe(AiEdit::DONE)
        ->and($result['title'])->toBe('Пётр Великий')
        ->and($slides)->toHaveCount(5)
        ->and($slides[0]['image']['path'])->toBe('presentations/1/images/cover.jpg')
        ->and($slides[0]['variant'])->toBe('split')
        ->and($slides[1]['heading'])->toBe('Реформы коротко')
        ->and($slides[1]['variant'])->toBe('cards')
        ->and($slides[1]['marker'])->toBe('dot')
        ->and($slides[2])->not->toHaveKey('image')
        ->and($slides[4]['layout'])->toBe('sources');
});

test('правка одного слайда меняет только его', function () {
    Http::fake(['gw.test/*' => editReply(['slides' => [
        ['source' => 1, 'layout' => 'bullets', 'heading' => 'Реформы для школьников', 'notes' => '', 'bullets' => [
            ['title' => 'Армия', 'text' => 'Солдат стали набирать по новым правилам.', 'icon' => 'none'],
        ]],
    ]])]);

    $presentation = editableDeck();
    $edit = $presentation->aiEdits()->create([
        'user_id' => $presentation->user_id,
        'instruction' => 'перепиши для школьников',
        'slide_index' => 1,
        'source' => draftOf($presentation),
        'status' => AiEdit::PENDING,
    ]);

    (new EditWithAi($edit))->handle();

    $slides = $edit->refresh()->result['slides'];

    expect($slides)->toHaveCount(4)
        ->and($slides[0]['heading'])->toBe('Пётр I')
        ->and($slides[1]['heading'])->toBe('Реформы для школьников')
        ->and($slides[2]['heading'])->toBe('Итоги');
});

test('лимит правок по тарифу: без подписки 3, в «Профи» 7', function () {
    Queue::fake();
    $presentation = editableDeck();
    $user = $presentation->user;

    expect($user->aiEditsLimit())->toBe(3);

    foreach (range(1, 3) as $i) {
        $presentation->aiEdits()->create([
            'user_id' => $user->id, 'instruction' => "правка {$i}",
            'source' => draftOf($presentation), 'status' => AiEdit::DONE,
        ]);
    }

    $this->actingAs($user)
        ->postJson(route('presentations.ai-edits.store', $presentation), ['instruction' => 'ещё одну', ...draftOf($presentation)])
        ->assertStatus(429);

    $user->forceFill(['plan' => 'pro', 'plan_until' => now()->addDays(10)])->save();

    expect($user->refresh()->aiEditsLimit())->toBe(7);

    $this->actingAs($user)
        ->postJson(route('presentations.ai-edits.store', $presentation), ['instruction' => 'ещё одну', ...draftOf($presentation)])
        ->assertStatus(202)
        ->assertJson(['left' => 3, 'limit' => 7]);

    Queue::assertPushed(EditWithAi::class);
});

test('неудачная правка не считается', function () {
    Http::fake(['gw.test/*' => Http::response(['error' => ['message' => 'bad']], 400)]);

    $presentation = editableDeck();
    $edit = $presentation->aiEdits()->create([
        'user_id' => $presentation->user_id, 'instruction' => 'что-то',
        'source' => draftOf($presentation), 'status' => AiEdit::PENDING,
    ]);

    (new EditWithAi($edit))->handle();

    $this->actingAs($presentation->user)
        ->getJson(route('presentations.ai-edits.show', [$presentation, $edit]))
        ->assertJson(['status' => 'failed', 'left' => 3]);
});

test('сохранение кладёт прежнюю версию в историю, откат её возвращает', function () {
    Queue::fake();
    $presentation = editableDeck();
    $user = $presentation->user;

    $slides = $presentation->outline['slides'];
    $slides[1]['heading'] = 'Новый заголовок';

    $this->actingAs($user)->put(route('presentations.outline', $presentation), [
        'title' => 'Пётр I', 'subtitle' => null, 'slides' => $slides, 'fromAi' => true,
    ])->assertRedirect();

    $version = $presentation->versions()->first();

    expect($presentation->refresh()->outline['slides'][1]['heading'])->toBe('Новый заголовок')
        ->and($version->reason)->toBe('ai')
        ->and($version->outline['slides'][1]['heading'])->toBe('Реформы');

    $presentation->forceFill(['status' => PresentationStatus::Ready])->save();

    $this->actingAs($user)->getJson(route('presentations.versions', $presentation))
        ->assertJsonPath('versions.0.label', 'До правки ИИ');

    $this->actingAs($user)->post(route('presentations.versions.restore', [$presentation, $version]))
        ->assertRedirect();

    expect($presentation->refresh()->outline['slides'][1]['heading'])->toBe('Реформы')
        // Откат тоже попадает в историю — его можно отменить
        ->and($presentation->versions()->count())->toBe(2);

    Queue::assertPushed(RenderPresentation::class);
});

test('картинки из прежних версий не удаляются при чистке', function () {
    Storage::fake(config('deck.disk'));
    $presentation = editableDeck();
    $disk = Storage::disk(config('deck.disk'));
    $dir = 'presentations/'.$presentation->id.'/images';
    $disk->put("{$dir}/old.jpg", 'x');

    $outline = $presentation->outline;
    $outline['slides'][1]['image'] = ['path' => "{$dir}/old.jpg", 'side' => 'right'];
    $presentation->update(['outline' => $outline]);
    $presentation->rememberVersion('edit');

    unset($outline['slides'][1]['image']);
    $presentation->update(['outline' => $outline]);
    $presentation->pruneImages();

    expect($disk->exists("{$dir}/old.jpg"))->toBeTrue();
});
