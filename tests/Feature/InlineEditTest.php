<?php

use App\Enums\PresentationStatus;
use App\Models\Presentation;
use App\Models\User;
use App\Services\Deck\DeckRenderer;
use Illuminate\Support\Facades\Queue;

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

test('текстовый слайд: заголовок и абзац, правится на месте, принимает картинку', function () {
    Queue::fake();
    $presentation = inlineDeck();
    $slides = [
        ['layout' => 'title', 'heading' => 'Пётр I'],
        ['layout' => 'text', 'heading' => 'Главное', 'body' => "Первый абзац.\n\nВторой абзац."],
    ];

    $html = $this->actingAs($presentation->user)
        ->post(route('presentations.preview', $presentation), ['title' => 'Пётр I', 'slides' => $slides])
        ->assertOk()
        ->getContent();

    expect($html)
        ->toContain('slide--text')
        ->toContain('data-edit="body"')
        ->toContain('Второй абзац.')
        ->toMatch('/data-n="1"[^>]*data-can-image="1"/');

    // И сохраняется: тип и текст проходят проверку структуры
    $this->actingAs($presentation->user)
        ->putJson(route('presentations.outline', $presentation), [
            'title' => 'Пётр I', 'subtitle' => null, 'slides' => $slides,
        ])
        ->assertOk();

    expect($presentation->refresh()->outline['slides'][1]['body'])->toBe("Первый абзац.\n\nВторой абзац.");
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

test('в редакторе пункты помечены для кнопок «убрать» и «+ пункт», в показе — нет', function () {
    $presentation = inlineDeck();

    $edited = app(DeckRenderer::class)->html($presentation, forScreen: true, editable: true);

    expect($edited)
        ->toContain('data-item="bullets.0"')
        ->toContain('data-item="bullets.1"')
        ->toContain('data-list="bullets" data-max="6"')
        // У обложки списка нет — пополнять нечего
        ->toContain('data-n="0" data-list=""');

    $shown = app(DeckRenderer::class)->html($presentation, forScreen: true);

    expect($shown)->not->toContain('data-item')->not->toContain('data-list');
});

test('свой фон слайда: светлый — тёмный текст, тёмный — светлый; чужое значение не проходит', function () {
    $html = '<div class="slide slide--chart"><h2>Тест</h2></div>';

    expect(DeckRenderer::withBackground($html, '#FDF6E3'))
        ->toContain('--paper:#FDF6E3')
        ->toContain('--ink:#13161A')
        ->and(DeckRenderer::withBackground($html, '#101828'))
        ->toContain('--ink:#FFFFFF')
        ->and(DeckRenderer::withBackground($html, 'red;}body{display:none'))
        ->toBe($html)
        ->and(DeckRenderer::withBackground($html, null))
        ->toBe($html);
});

test('фон слайда и картинка фоном доходят до вёрстки и сохраняются', function () {
    Queue::fake();
    $presentation = inlineDeck();
    $outline = $presentation->outline;
    $outline['slides'][2]['background'] = '#101828';
    $presentation->update(['outline' => $outline]);

    expect(app(DeckRenderer::class)->html($presentation, forScreen: true))
        ->toContain('--paper:#101828');

    $slides = $outline['slides'];
    $slides[2]['image'] = ['path' => 'presentations/1/images/2-abc.jpg', 'side' => 'background'];

    $this->actingAs($presentation->user)
        ->putJson(route('presentations.outline', $presentation), [
            'title' => 'Пётр I', 'subtitle' => null, 'slides' => $slides,
        ])
        ->assertOk();

    $slides[2]['background'] = 'javascript:alert(1)';

    $this->actingAs($presentation->user)
        ->putJson(route('presentations.outline', $presentation), [
            'title' => 'Пётр I', 'subtitle' => null, 'slides' => $slides,
        ])
        ->assertStatus(422);
});

test('оформление текста: размер, цвет, начертание и выравнивание — у поля и у пункта', function () {
    $slide = [
        'layout' => 'bullets',
        'heading' => 'Реформы',
        'style' => ['heading' => ['size' => 'xl', 'color' => '#AA0000', 'bold' => false, 'align' => 'center']],
        'bullets' => [
            ['title' => 'Армия', 'text' => 'Рекруты', 'style' => ['title' => ['italic' => true, 'underline' => true, 'strike' => true]]],
        ],
    ];

    expect(DeckRenderer::field($slide, 'heading'))
        ->toContain('data-fx-size="xl"')
        ->toContain('color:#AA0000')
        ->toContain('font-weight:400')
        ->toContain('text-align:center')
        ->and(DeckRenderer::field($slide, 'bullets.0.title'))
        ->toContain('font-style:italic')
        ->toContain('text-decoration:underline line-through')
        // Свой стиль элемента в шаблоне не теряется
        ->and(DeckRenderer::field($slide, 'bullets.0.text', 'font-size: 11pt;'))
        ->toBe(' style="font-size: 11pt;"')
        ->and(DeckRenderer::field($slide, 'subheading', '', editable: true))
        ->toBe(' data-edit="subheading"');
});

test('оформление сохраняется, а чужие значения не проходят', function () {
    Queue::fake();
    $presentation = inlineDeck();
    $slides = $presentation->outline['slides'];
    $slides[2]['style'] = ['heading' => ['size' => 'lg', 'color' => '#123456']];
    $slides[2]['bullets'][0]['style'] = ['title' => ['bold' => true]];

    $this->actingAs($presentation->user)
        ->putJson(route('presentations.outline', $presentation), ['title' => 'Пётр I', 'slides' => $slides])
        ->assertOk();

    expect($presentation->refresh()->outline['slides'][2]['style']['heading']['size'])->toBe('lg');

    $slides[2]['style']['heading']['color'] = 'red;}body{display:none';

    $this->actingAs($presentation->user)
        ->putJson(route('presentations.outline', $presentation), ['title' => 'Пётр I', 'slides' => $slides])
        ->assertStatus(422);
});

test('размер текста — шрифтом относительно темы: текст оборачивается в span', function () {
    $html = '<div class="slide"><h2 data-fx-size="lg" style="color:#AA0000;">Реформы</h2><div class="bullet-text">Как есть</div></div>';

    expect(DeckRenderer::withSizes($html))
        ->toContain('<h2 data-fx-size="lg" style="color:#AA0000;"><span class="fx-size" style="font-size:1.2em">Реформы</span></h2>')
        ->toContain('<div class="bullet-text">Как есть</div>');
});
