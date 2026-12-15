<?php

use App\Models\Presentation;
use App\Models\User;
use App\Services\Deck\DeckRenderer;
use App\Support\StressDeck;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\View;

/*
   Дизайн-системы: каждый стиль выдерживает «злую» презентацию
   (все типы слайдов, длинные тексты), разметка правки на месте не
   теряется, а своя разметка слайда у стиля подменяет общую.
*/

function stressPresentation(string $theme): Presentation
{
    $presentation = new Presentation(['topic' => 'Проверка']);
    $presentation->id = 0;
    $presentation->outline = StressDeck::outline();
    $presentation->theme = $theme;

    return $presentation;
}

test('каждая тема рисует все типы слайдов и не теряет разметку правки', function (string $theme) {
    $outline = StressDeck::outline();
    $html = app(DeckRenderer::class)->html(stressPresentation($theme), $theme, forScreen: true, editable: true);

    // Каждый слайд на месте
    expect(substr_count($html, 'data-n="'))->toBe(count($outline['slides']));

    // Тексты каждого типа помечены для правки на месте
    foreach (['heading', 'bullets.5.text', 'stats.0.value', 'quote.text', 'body', 'subheading'] as $path) {
        expect($html)->toContain('data-edit="'.$path.'"');
    }

    expect($html)->toContain('data-item="bullets.0"')
        ->toContain('class="pageno"');
})->with(
    // Набор строится до запуска приложения — config() ещё нет, читаем файл
    array_keys((require __DIR__.'/../../config/deck.php')['themes']),
);

test('своя разметка слайда у стиля подменяет общую, остальные слайды — общие', function () {
    $dir = storage_path('framework/testing/design-views');
    File::ensureDirectoryExists($dir.'/deck/styles/precise/slides');
    File::put($dir.'/deck/styles/precise/slides/quote.blade.php',
        '<div class="slide slide--own-quote"><p{!! $edit(\'quote.text\') !!}>{{ $slide[\'quote\'][\'text\'] }}</p><div class="pageno">{{ $index + 1 }}</div></div>');
    View::addLocation($dir);

    try {
        $html = app(DeckRenderer::class)->html(stressPresentation('precise'), 'precise', forScreen: true, editable: true);

        expect($html)->toContain('slide--own-quote')
            // Правка на месте работает и в своей разметке
            ->toMatch('/data-n="\d+"[^>]*class="slide slide--own-quote/')
            // Остальные слайды — из общей разметки
            ->toContain('slide--text');
    } finally {
        File::deleteDirectory($dir);
    }
});

test('галерея шаблонов — только для админа, рисует любой шаблон', function () {
    config(['admin.emails' => ['boss@example.com']]);
    $admin = User::factory()->create(['email' => 'boss@example.com']);
    // Страница — Inertia: в тестах без собранного фронта
    $this->withoutVite();

    $this->actingAs(User::factory()->create())->get('/admin/templates')->assertNotFound();

    $this->actingAs($admin)->get('/admin/templates')->assertOk();

    foreach (array_keys(config('deck.templates')) as $key) {
        $this->actingAs($admin)->get("/admin/templates/{$key}/preview")
            ->assertOk()
            ->assertSee('slide--cover', false);
    }

    $this->actingAs($admin)->get('/admin/templates/nope/preview')->assertNotFound();
});

test('фоны обложки и «Итога» встраиваются только у стиля самой презентации', function () {
    $memphis = app(DeckRenderer::class)->html(stressPresentation('memphis'), 'memphis', forScreen: true, editable: true);
    $precise = app(DeckRenderer::class)->html(stressPresentation('precise'), 'precise', forScreen: true, editable: true);

    // Обложка и итог — по картинке, без чужих стилей
    expect(substr_count($memphis, 'data:image/webp;base64,'))->toBe(2)
        ->and($precise)->not->toContain('data:image/webp;base64,');
});
