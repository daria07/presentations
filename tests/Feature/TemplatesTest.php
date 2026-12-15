<?php

use App\Enums\PresentationStatus;
use App\Jobs\RenderPresentation;
use App\Models\Presentation;
use App\Models\User;
use App\Services\Deck\DeckRenderer;
use App\Services\Deck\Templates;
use Illuminate\Support\Facades\Queue;

/*
   Шаблоны: тема, гамма, обложка, итог и раскладки разом. У каждого
   шаблона своя обложка; у двух — без фото.
*/

function templatedDeck(): Presentation
{
    $bullets = fn () => [
        ['title' => 'Первый', 'text' => 'Короткий текст пункта.', 'icon' => null],
        ['title' => 'Второй', 'text' => 'Короткий текст пункта.', 'icon' => null],
        ['title' => 'Третий', 'text' => 'Короткий текст пункта.', 'icon' => null],
        ['title' => 'Четвёртый', 'text' => 'Короткий текст пункта.', 'icon' => null],
    ];

    $presentation = Presentation::create([
        'user_id' => User::factory()->create()->id,
        'topic' => 'Тема',
        'theme' => 'bold',
        'palette' => 'clay',
        'outline' => ['title' => 'Тема', 'slides' => [
            ['layout' => 'title', 'heading' => 'Тема', 'variant' => 'photo'],
            ['layout' => 'bullets', 'heading' => 'Раз', 'bullets' => $bullets()],
            ['layout' => 'bullets', 'heading' => 'Два', 'bullets' => $bullets()],
            ['layout' => 'closing', 'heading' => 'Итоги', 'bullets' => $bullets()],
        ]],
    ]);
    $presentation->forceFill(['status' => PresentationStatus::Ready, 'file_path' => 'presentations/1.pdf'])->save();

    return $presentation;
}

test('все шаблоны видны в интерфейсе, обложки — из известных раскладок', function () {
    $covers = array_column(config('deck.templates'), 'cover');

    // Шаблоны могут делить раскладку обложки («Швейцарский», «Брутализм»
    // и «Мемфис» — без фото) — отличаются они темой и палитрой
    expect($covers)->toHaveCount(9)
        ->and(array_diff($covers, ['photo', 'split', 'bottom', 'center', 'plain', 'center-plain']))->toBe([])
        ->and(Templates::forUi())->toHaveCount(9);
});

test('шаблон без фото обложку не рисует', function () {
    expect(Templates::coverPhoto('swiss'))->toBeFalse()
        ->and(Templates::coverPhoto('memphis'))->toBeFalse()
        ->and(Templates::coverPhoto('precise'))->toBeTrue()
        // Без шаблона — как всегда, с фото
        ->and(Templates::coverPhoto(null))->toBeTrue();
});

test('смена шаблона у готовой презентации: оформление, обложка, итог, раскладки', function () {
    Queue::fake();
    $presentation = templatedDeck();

    $this->actingAs($presentation->user)
        ->post(route('presentations.template', $presentation), ['template' => 'soft'])
        ->assertRedirect();

    $presentation->refresh();
    $slides = $presentation->outline['slides'];
    $allowed = config('deck.templates.soft.bullets');

    expect($presentation->template)->toBe('soft')
        ->and($presentation->theme)->toBe('soft')
        ->and($presentation->palette)->toBe('sage')
        ->and($presentation->status)->toBe(PresentationStatus::Generating)
        ->and($slides[0]['variant'])->toBe('center')
        ->and($slides[3]['variant'])->toBe('split')
        ->and([...$allowed, 'list'])->toContain($slides[1]['variant'])
        ->and([...$allowed, 'list'])->toContain($slides[2]['variant'])
        // Текст не тронут
        ->and($slides[1]['bullets'][0]['title'])->toBe('Первый');

    Queue::assertPushed(RenderPresentation::class);

    // Обложка без фото рисуется по центру
    expect(app(DeckRenderer::class)->html($presentation, forScreen: true))->toContain('slide--cover-center');
});

test('чужой шаблон не примут', function () {
    $presentation = templatedDeck();

    $this->actingAs($presentation->user)
        ->post(route('presentations.template', $presentation), ['template' => 'nope'])
        ->assertSessionHasErrors('template');
});

test('у шаблонов в галерее картинка-превью и раздел', function () {
    $list = collect(Templates::forUi())->keyBy('key');

    expect($list['luxury']['preview'])->toStartWith('/images/templates/luxury.webp?v=')
        ->and($list['precise']['preview'])->toStartWith('/images/templates/precise.webp?v=')
        // Превью есть у всех девяти: без картинки галерея рисовала бы мини-обложку
        ->and($list->whereNull('preview')->count())->toBe(0)
        // Разделы галереи: старые темы — «Простые», новые — «Дизайнерские»
        ->and($list->where('group', 'simple')->keys()->all())->toBe(['precise', 'bold', 'soft'])
        ->and($list->where('group', 'design')->count())->toBe(6);
});
