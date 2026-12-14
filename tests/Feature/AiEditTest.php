<?php

use App\Enums\PresentationStatus;
use App\Jobs\EditWithAi;
use App\Jobs\RedrawImage;
use App\Jobs\RenderPresentation;
use App\Models\AiEdit;
use App\Models\Presentation;
use App\Models\User;
use App\Services\Deck\DeckRenderer;
use App\Services\Images\Illustrator;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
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

test('страница презентации сохраняет правку без перехода и отменяет шаг за шагом', function () {
    Queue::fake();
    $presentation = editableDeck();
    $user = $presentation->user;

    $put = function (string $heading) use ($presentation, $user) {
        $slides = $presentation->refresh()->outline['slides'];
        $slides[1]['heading'] = $heading;

        return $this->actingAs($user)->putJson(route('presentations.outline', $presentation), [
            'title' => 'Пётр I', 'subtitle' => null, 'slides' => $slides,
        ]);
    };

    $put('Первая правка')->assertOk()->assertJson(['undoCount' => 1]);
    $put('Вторая правка')->assertOk()->assertJson(['undoCount' => 2]);

    $this->actingAs($user)->postJson(route('presentations.undo', $presentation))
        ->assertOk()
        ->assertJsonPath('outline.slides.1.heading', 'Первая правка')
        ->assertJson(['undoCount' => 1]);

    $this->actingAs($user)->postJson(route('presentations.undo', $presentation))
        ->assertOk()
        ->assertJsonPath('outline.slides.1.heading', 'Реформы')
        ->assertJson(['undoCount' => 0]);

    $this->actingAs($user)->postJson(route('presentations.undo', $presentation))
        ->assertStatus(422);

    expect($presentation->refresh()->outline['slides'][1]['heading'])->toBe('Реформы');
});

test('страница презентации возвращает любую версию из истории без перехода', function () {
    Queue::fake();
    $presentation = editableDeck();
    $user = $presentation->user;

    $slides = $presentation->outline['slides'];
    $slides[1]['heading'] = 'Правка';
    $this->actingAs($user)->putJson(route('presentations.outline', $presentation), [
        'title' => 'Пётр I', 'subtitle' => null, 'slides' => $slides,
    ])->assertOk();

    $version = $presentation->history()->orderByDesc('id')->firstOrFail();

    $this->actingAs($user)
        ->postJson(route('presentations.versions.restore', [$presentation, $version]))
        ->assertOk()
        ->assertJsonPath('outline.slides.1.heading', 'Реформы')
        ->assertJson(['undoCount' => 2, 'redoCount' => 0]);
});

test('отмена текста не перекрашивает презентацию', function () {
    Queue::fake();
    $presentation = editableDeck();
    $presentation->update(['theme' => 'bold', 'palette' => 'clay']);
    $presentation->rememberVersion('edit');
    $presentation->update(['theme' => 'soft', 'palette' => 'wine']);

    $this->actingAs($presentation->user)->postJson(route('presentations.undo', $presentation))
        ->assertOk()
        ->assertJson(['theme' => 'soft', 'palette' => 'wine']);
});

test('чужую презентацию отменить нельзя', function () {
    $presentation = editableDeck();
    $presentation->rememberVersion('edit');

    $this->actingAs(User::factory()->create())
        ->postJson(route('presentations.undo', $presentation))
        ->assertForbidden();
});

test('просьба не про текст не меняет слайды и не идёт в счёт', function () {
    Http::fake(['gw.test/*' => editReply([
        'slides' => [],
        'nothing_done' => true,
        'note' => 'Картинки ИИ не меняет — убрать её можно в редакторе.',
    ])]);

    $presentation = editableDeck();
    $edit = $presentation->aiEdits()->create([
        'user_id' => $presentation->user_id, 'instruction' => 'поменяй картинку',
        'source' => draftOf($presentation), 'status' => AiEdit::PENDING,
    ]);

    (new EditWithAi($edit))->handle();

    expect($edit->refresh()->status)->toBe(AiEdit::FAILED)
        ->and($edit->error)->toContain('Картинки');

    $this->actingAs($presentation->user)
        ->getJson(route('presentations.ai-edits.show', [$presentation, $edit]))
        ->assertJson(['left' => 3]);
});

test('просьба про картинку из чата уходит художнику той же правкой', function () {
    Queue::fake();
    Http::fake(['gw.test/*' => editReply([
        'slides' => [],
        'nothing_done' => true,
        'reply' => 'Передала художнику: сделаем обложку вечерней.',
        'picture' => ['slide' => 0, 'action' => 'edit', 'request' => 'сделай вечер'],
    ])]);

    $presentation = editableDeck();
    $edit = $presentation->aiEdits()->create([
        'user_id' => $presentation->user_id, 'instruction' => 'сделай фото на обложке вечерним',
        'source' => draftOf($presentation), 'status' => AiEdit::PENDING,
    ]);

    (new EditWithAi($edit))->handle();

    expect($edit->refresh()->status)->toBe(AiEdit::PENDING)
        ->and($edit->slide_index)->toBe(0);

    Queue::assertPushed(RedrawImage::class, fn ($job) => $job->edit->id === $edit->id
        && $job->edit->source['mode'] === 'edit'
        && $job->edit->source['request'] === 'сделай вечер'
        && $job->edit->source['path'] === 'presentations/1/images/cover.jpg'
        && $job->edit->source['format'] === 'cover');
});

test('картинку туда, где ей негде встать, ИИ художнику не передаёт', function () {
    Queue::fake();
    Http::fake(['gw.test/*' => editReply([
        'slides' => [],
        'nothing_done' => true,
        'note' => 'На этом слайде картинке негде встать.',
        'picture' => ['slide' => 99, 'action' => 'draw', 'request' => 'маяк'],
    ])]);

    $presentation = editableDeck();
    $edit = $presentation->aiEdits()->create([
        'user_id' => $presentation->user_id, 'instruction' => 'добавь маяк',
        'source' => draftOf($presentation), 'status' => AiEdit::PENDING,
    ]);

    (new EditWithAi($edit))->handle();

    expect($edit->refresh()->status)->toBe(AiEdit::FAILED);
    Queue::assertNothingPushed();
});

test('«Написать с ИИ» у речи докладчика меняет только заметки слайда', function () {
    Http::fake(['gw.test/*' => editReply([
        'slides' => [[
            'source' => 1, 'layout' => 'bullets', 'heading' => 'Переписанный заголовок',
            'bullets' => [['title' => 'Другое', 'text' => 'Совсем другое.', 'icon' => 'none']],
            'notes' => 'Расскажу, как Пётр перестроил армию и флот.',
        ]],
    ])]);

    $presentation = editableDeck();
    $edit = $presentation->aiEdits()->create([
        'user_id' => $presentation->user_id, 'instruction' => 'Речь докладчика: перепиши — короче',
        'slide_index' => 1, 'source' => draftOf($presentation), 'status' => AiEdit::PENDING,
    ]);

    (new EditWithAi($edit))->handle();

    $slide = $edit->refresh()->result['slides'][1];

    expect($edit->status)->toBe(AiEdit::DONE)
        ->and($slide['notes'])->toBe('Расскажу, как Пётр перестроил армию и флот.')
        ->and($slide['heading'])->toBe('Реформы')
        ->and($slide['bullets'][0]['title'])->toBe('Армия');
});

test('частые запросы к превью не съедают лимит частоты правок через ИИ', function () {
    Queue::fake();
    $presentation = editableDeck();

    foreach (range(1, 15) as $i) {
        $this->actingAs($presentation->user)->getJson(route('presentations.status', $presentation))->assertOk();
    }

    $this->actingAs($presentation->user)
        ->postJson(route('presentations.ai-edits.store', $presentation), ['instruction' => 'сделай короче', ...draftOf($presentation)])
        ->assertStatus(202);
});

test('по просьбе указать автора ИИ пишет его в строку авторства на обложке', function () {
    Http::fake(['gw.test/*' => editReply(['slides' => [
        ['source' => 0, 'layout' => 'title', 'heading' => 'Пётр I', 'notes' => '', 'author' => 'Анна Петрова, 10 «Б»'],
    ]])]);

    $presentation = editableDeck();
    $edit = $presentation->aiEdits()->create([
        'user_id' => $presentation->user_id, 'instruction' => 'укажи автора: Анна Петрова, 10 «Б»',
        'slide_index' => 0, 'source' => draftOf($presentation), 'status' => AiEdit::PENDING,
    ]);

    (new EditWithAi($edit))->handle();

    $cover = $edit->refresh()->result['slides'][0];

    expect($cover['author'])->toBe('Анна Петрова, 10 «Б»')
        ->and($cover['heading'])->toBe('Пётр I')
        ->and($cover['image']['path'])->toBe('presentations/1/images/cover.jpg');
});

test('«Вернуть» возвращает отменённое, новая правка его обнуляет', function () {
    Queue::fake();
    $presentation = editableDeck();
    $user = $presentation->user;

    $put = function (string $heading) use ($presentation, $user) {
        $slides = $presentation->refresh()->outline['slides'];
        $slides[1]['heading'] = $heading;

        return $this->actingAs($user)->putJson(route('presentations.outline', $presentation), [
            'title' => 'Пётр I', 'subtitle' => null, 'slides' => $slides,
        ]);
    };

    $put('Первая');
    $put('Вторая');

    $this->actingAs($user)->postJson(route('presentations.undo', $presentation))
        ->assertJson(['undoCount' => 1, 'redoCount' => 1]);
    $this->actingAs($user)->postJson(route('presentations.undo', $presentation))
        ->assertJsonPath('outline.slides.1.heading', 'Реформы')
        ->assertJson(['undoCount' => 0, 'redoCount' => 2]);

    $this->actingAs($user)->postJson(route('presentations.redo', $presentation))
        ->assertJsonPath('outline.slides.1.heading', 'Первая')
        ->assertJson(['undoCount' => 1, 'redoCount' => 1]);
    $this->actingAs($user)->postJson(route('presentations.redo', $presentation))
        ->assertJsonPath('outline.slides.1.heading', 'Вторая')
        ->assertJson(['undoCount' => 2, 'redoCount' => 0]);

    $this->actingAs($user)->postJson(route('presentations.undo', $presentation));
    $put('Третья')->assertJson(['redoCount' => 0]);

    expect($presentation->redos()->count())->toBe(0);

    $this->actingAs($user)->postJson(route('presentations.redo', $presentation))->assertStatus(422);

    // Шаги «Вернуть» в списке версий не показываем
    $this->actingAs($user)->getJson(route('presentations.versions', $presentation))
        ->assertJsonCount($presentation->history()->count(), 'versions');
});

test('своя картинка: загружается в папку презентации и отдаёт путь', function () {
    Storage::fake(config('deck.disk'));
    $presentation = editableDeck();

    $path = $this->actingAs($presentation->user)
        ->post(route('presentations.images.store', $presentation), [
            'slide' => 1,
            'image' => UploadedFile::fake()->image('photo.png', 800, 600),
        ], ['Accept' => 'application/json'])
        ->assertOk()
        ->json('path');

    expect($path)->toStartWith(DeckRenderer::imageDir($presentation).'/1-')
        ->and(Storage::disk(config('deck.disk'))->exists($path))->toBeTrue();

    $this->actingAs($presentation->user)
        ->post(route('presentations.images.store', $presentation), [
            'slide' => 1,
            'image' => UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf'),
        ], ['Accept' => 'application/json'])
        ->assertStatus(422);
});

test('нарисовать картинку ИИ — это правка через ИИ: в счёт и в очередь', function () {
    Queue::fake();
    $presentation = editableDeck();

    $this->actingAs($presentation->user)
        ->postJson(route('presentations.ai-images.store', $presentation), [
            'slide' => 1, 'scene' => 'маяк на скале на закате', 'side' => 'right',
        ])
        ->assertStatus(202)
        ->assertJson(['left' => 2, 'limit' => 3]);

    Queue::assertPushed(RedrawImage::class, fn ($job) => $job->edit->source['scene'] === 'маяк на скале на закате'
        && $job->edit->source['format'] === 'square');
});

test('задача рисует картинку и отдаёт её в результат правки', function () {
    $presentation = editableDeck();
    $edit = $presentation->aiEdits()->create([
        'user_id' => $presentation->user_id, 'instruction' => 'Картинка: маяк',
        'slide_index' => 0, 'source' => ['scene' => 'маяк', 'side' => 'cover', 'format' => 'cover'],
        'status' => AiEdit::PENDING,
    ]);

    $illustrator = Mockery::mock(Illustrator::class);
    $illustrator->shouldReceive('drawOne')->once()
        ->withArgs(fn ($p, $index, $scene, $format) => $index === 0 && $scene === 'маяк' && $format === 'cover')
        ->andReturn('presentations/1/images/0-abc.jpg');

    (new RedrawImage($edit))->handle($illustrator);

    expect($edit->refresh()->status)->toBe(AiEdit::DONE)
        ->and($edit->result['image'])->toBe(['path' => 'presentations/1/images/0-abc.jpg', 'scene' => 'маяк', 'side' => 'cover']);
});

test('поправить картинку через ИИ — тоже правка из лимита, правят нынешнюю', function () {
    Queue::fake();
    $presentation = editableDeck();
    $outline = $presentation->outline;
    $outline['slides'][1]['image'] = ['path' => 'presentations/1/images/1-old.jpg', 'scene' => 'маяк', 'side' => 'right'];
    $presentation->update(['outline' => $outline]);

    $this->actingAs($presentation->user)
        ->postJson(route('presentations.ai-images.store', $presentation), [
            'slide' => 1, 'mode' => 'edit', 'request' => 'сделай вечер', 'side' => 'right',
        ])
        ->assertStatus(202)
        ->assertJson(['left' => 2, 'limit' => 3]);

    Queue::assertPushed(RedrawImage::class, fn ($job) => $job->edit->source['mode'] === 'edit'
        && $job->edit->source['request'] === 'сделай вечер'
        && $job->edit->source['path'] === 'presentations/1/images/1-old.jpg'
        && $job->edit->instruction === 'Поправить картинку: сделай вечер');
});

test('поправить картинку нельзя без просьбы и без картинки', function () {
    Queue::fake();
    $presentation = editableDeck();
    $outline = $presentation->outline;
    unset($outline['slides'][1]['image']);
    $presentation->update(['outline' => $outline]);

    $this->actingAs($presentation->user)
        ->postJson(route('presentations.ai-images.store', $presentation), [
            'slide' => 1, 'mode' => 'edit', 'request' => 'сделай вечер',
        ])
        ->assertStatus(422);

    $this->actingAs($presentation->user)
        ->postJson(route('presentations.ai-images.store', $presentation), [
            'slide' => 1, 'mode' => 'edit', 'request' => '',
        ])
        ->assertStatus(422);

    Queue::assertNothingPushed();
});

test('задача правит картинку и отдаёт новую в результат', function () {
    $presentation = editableDeck();
    $edit = $presentation->aiEdits()->create([
        'user_id' => $presentation->user_id, 'instruction' => 'Поправить картинку: сделай вечер',
        'slide_index' => 1, 'source' => [
            'mode' => 'edit', 'request' => 'сделай вечер', 'path' => 'presentations/1/images/1-old.jpg',
            'scene' => 'маяк', 'side' => 'left', 'format' => 'square',
        ],
        'status' => AiEdit::PENDING,
    ]);

    $illustrator = Mockery::mock(Illustrator::class);
    $illustrator->shouldReceive('editOne')->once()
        ->withArgs(fn ($p, $index, $path, $scene, $request, $format) => $index === 1
            && $path === 'presentations/1/images/1-old.jpg' && $request === 'сделай вечер' && $format === 'square')
        ->andReturn(['path' => 'presentations/1/images/1-new.jpg', 'scene' => 'маяк']);

    (new RedrawImage($edit))->handle($illustrator);

    expect($edit->refresh()->status)->toBe(AiEdit::DONE)
        ->and($edit->reply)->toBe('Поправила картинку на слайде 2.')
        ->and($edit->result['image'])->toBe(['path' => 'presentations/1/images/1-new.jpg', 'scene' => 'маяк', 'side' => 'left']);
});

test('чат: переписка с ответом ИИ, «вернуть как было» и «очистить»', function () {
    Queue::fake();
    $presentation = editableDeck();
    $user = $presentation->user;

    $edit = $presentation->aiEdits()->create([
        'user_id' => $user->id, 'instruction' => 'сделай короче',
        'source' => draftOf($presentation), 'status' => AiEdit::DONE,
        'reply' => 'Сократила заголовок.',
    ]);

    // Страница сохраняет результат правки и называет её — сервер запоминает версию «до»
    $slides = $presentation->outline['slides'];
    $slides[1]['heading'] = 'Коротко';

    $this->actingAs($user)->putJson(route('presentations.outline', $presentation), [
        'title' => 'Пётр I', 'slides' => $slides, 'fromAi' => true, 'aiEdit' => $edit->id,
    ])->assertOk();

    expect($edit->refresh()->version_id)->not->toBeNull();

    $this->actingAs($user)->getJson(route('presentations.ai-edits.index', $presentation))
        ->assertOk()
        ->assertJsonPath('messages.0.reply', 'Сократила заголовок.')
        ->assertJsonPath('messages.0.canRevert', true);

    $this->actingAs($user)->postJson(route('presentations.ai-edits.revert', [$presentation, $edit]))
        ->assertOk()
        ->assertJsonPath('outline.slides.1.heading', 'Реформы');

    expect($presentation->refresh()->outline['slides'][1]['heading'])->toBe('Реформы');

    $this->actingAs($user)->postJson(route('presentations.ai-edits.clear', $presentation))->assertOk();

    $this->actingAs($user)->getJson(route('presentations.ai-edits.index', $presentation))
        ->assertJsonCount(0, 'messages')
        // Очищенное в лимите остаётся
        ->assertJson(['left' => 2]);
});

test('чужую переписку не видно', function () {
    $presentation = editableDeck();

    $this->actingAs(User::factory()->create())
        ->getJson(route('presentations.ai-edits.index', $presentation))
        ->assertForbidden();
});
