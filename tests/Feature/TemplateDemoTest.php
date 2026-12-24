<?php

use App\Support\DemoDeck;
use Inertia\Testing\AssertableInertia as Assert;

/*
   Демо шаблона /templates/{ключ}: с лендинга смотрят живые слайды
   в шаблоне, без входа. Ничего не сохраняется в базу.
*/

test('страница демо открывается без входа для каждого шаблона', function (string $template) {
    // Страница берёт скрипты из сборки фронтенда; тесту сборка не нужна
    $this->withoutVite();

    $this->get('/templates/'.$template)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('templates/Demo')
            ->where('template.key', $template)
            ->where('embed', false));
})->with(
    // Набор строится до запуска приложения — config() ещё нет, читаем файл
    array_keys((require __DIR__.'/../../config/deck.php')['templates']),
);

test('слайды демо отдаются в стиле шаблона и без водяного знака', function () {
    $html = $this->get(route('templates.demo.slides', 'memphis'))
        ->assertOk()
        ->assertSee(DemoDeck::outline()['slides'][0]['heading'])
        ->getContent();

    expect($html)->toContain('data-style="memphis"')
        ->not->toContain('<div class="watermark"');
    $this->assertDatabaseCount('presentations', 0);
});

test('в окне лендинга (?embed=1) — без шапки сайта', function () {
    $this->withoutVite();

    $this->get('/templates/luxury?embed=1&utm_source=yandex')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('embed', true));
});

test('неизвестный шаблон — 404', function () {
    $this->get('/templates/nope')->assertNotFound();
    $this->get('/templates/nope/slides')->assertNotFound();
});
