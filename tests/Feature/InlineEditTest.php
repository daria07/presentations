<?php

use App\Enums\PresentationStatus;
use App\Models\Presentation;
use App\Models\User;
use App\Services\Deck\DeckRenderer;

/*
   Правка текста прямо на слайде: превью черновика помечает тексты
   путём в структуре, показ и PDF — нет.
*/

function inlineDeck(): Presentation
{
    $presentation = Presentation::create([
        'user_id' => User::factory()->create()->id,
        'topic' => 'Пётр I',
        'title' => 'Пётр I',
        'outline' => ['title' => 'Пётр I', 'slides' => [
            ['layout' => 'title', 'heading' => 'Пётр I'],
            ['layout' => 'bullets', 'heading' => 'Скрытый', 'hidden' => true, 'bullets' => [['title' => 'a', 'text' => 'b']]],
            ['layout' => 'bullets', 'heading' => 'Реформы', 'bullets' => [
                ['title' => 'Армия', 'text' => 'Рекруты.'],
                ['title' => 'Флот', 'text' => 'Балтика.'],
            ]],
            ['layout' => 'quote', 'heading' => 'Слова', 'quote' => ['text' => 'Цитата', 'author' => 'Автор']],
        ]],
    ]);
    $presentation->forceFill(['status' => PresentationStatus::Ready, 'unlocked_at' => now()])->save();

    return $presentation;
}

test('превью черновика помечает тексты и номера слайдов со скрытыми', function () {
    $presentation = inlineDeck();

    $html = $this->actingAs($presentation->user)
        ->post(route('presentations.preview', $presentation), [
            'title' => 'Пётр I',
            'slides' => $presentation->outline['slides'],
        ])
        ->assertOk()
        ->getContent();

    expect($html)
        ->toContain('data-n="0"')
        ->toContain('data-n="2"')
        ->toContain('data-n="3"')
        ->not->toContain('data-n="1"')
        ->toContain('data-edit="heading"')
        ->toContain('data-edit="bullets.1.text"')
        ->toContain('data-edit="quote.author"');
});

test('в показе и PDF пометок нет', function () {
    $html = app(DeckRenderer::class)->html(inlineDeck(), forScreen: true);

    expect($html)->not->toContain('data-edit')->not->toContain('data-n=');
});

test('авторство на обложке и надпись над выводом', function () {
    $presentation = inlineDeck();
    $outline = $presentation->outline;
    $outline['slides'][0]['author'] = 'Анна Петрова, 10 «Б»';
    $outline['slides'][] = ['layout' => 'closing', 'heading' => 'Вывод', 'eyebrow' => ''];
    $presentation->update(['outline' => $outline]);

    $html = app(DeckRenderer::class)->html($presentation, forScreen: true);

    expect($html)
        ->toContain('Анна Петрова, 10 «Б»')
        // Стёрли надпись — её нет совсем
        ->not->toContain('>Итог<');

    // В редакторе указанное авторство и надпись правятся прямо на слайде
    $edited = app(DeckRenderer::class)->html($presentation, forScreen: true, editable: true);

    expect($edited)->toContain('data-edit="eyebrow"')->toContain('data-edit="author"');
});

test('пустое авторство не маячит подсказкой даже в редакторе', function () {
    $html = app(DeckRenderer::class)->html(inlineDeck(), forScreen: true, editable: true);

    expect($html)->not->toContain('data-edit="author"');
});
