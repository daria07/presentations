<?php

use App\Services\Deck\LayoutVariants;

function bulletsOf(int $count, int $textLength = 60): array
{
    return array_map(fn ($i) => [
        'title' => "Пункт {$i}",
        'text' => str_repeat('а', $textLength),
        'icon' => null,
    ], range(1, $count));
}

test('длинные пункты остаются списком, короткие получают выбор', function () {
    expect(LayoutVariants::eligible(bulletsOf(4, 400)))->toBe(['list'])
        ->and(LayoutVariants::eligible(bulletsOf(4, 80)))->toContain('cards', 'columns', 'numbered', 'lead');
});

test('раскладки списков чередуются и не повторяются подряд', function () {
    $slides = [['layout' => 'title', 'heading' => 'Тема', 'image' => ['side' => 'cover']]];

    foreach (range(1, 8) as $i) {
        $slides[] = ['layout' => 'bullets', 'heading' => "Слайд {$i}", 'bullets' => bulletsOf(4)];
    }

    $result = LayoutVariants::assign($slides, 42);
    $variants = array_column(array_slice($result, 1), 'variant');

    foreach ($variants as $i => $variant) {
        if ($i > 0) {
            expect($variant)->not->toBe($variants[$i - 1]);
        }
    }

    // Используются все пять раскладок, а не одна-две
    expect(array_unique($variants))->toHaveCount(5)
        ->and($result[0]['variant'])->toBeIn(LayoutVariants::COVERS_PHOTO);
});

test('выбор стабилен для одной презентации', function () {
    $slides = [['layout' => 'bullets', 'heading' => 'x', 'bullets' => bulletsOf(3)]];

    expect(LayoutVariants::assign($slides, 7))->toBe(LayoutVariants::assign($slides, 7));
});

test('слайду с картинкой раскладка про запас, другие вёрстки не трогаем', function () {
    $slides = [
        ['layout' => 'bullets', 'heading' => 'x', 'bullets' => bulletsOf(3), 'image' => ['side' => 'right']],
        ['layout' => 'quote', 'heading' => 'y'],
    ];

    $result = LayoutVariants::assign($slides, 1);

    // Картинка не нарисовалась — слайд не станет ещё одним одинаковым списком
    expect($result[0]['variant'])->toBeIn(LayoutVariants::BULLETS)
        ->and($result[1])->not->toHaveKey('variant');
});

test('обложка без картинки — plain или center, длинное название не делим пополам', function () {
    $plain = LayoutVariants::assign([['layout' => 'title', 'heading' => 'Тема']], 3);
    expect($plain[0]['variant'])->toBeIn(LayoutVariants::COVERS_PLAIN);

    foreach (range(1, 20) as $seed) {
        $long = LayoutVariants::assign([[
            'layout' => 'title',
            'heading' => str_repeat('Очень длинное название ', 5),
            'image' => ['side' => 'cover'],
        ]], $seed);

        expect($long[0]['variant'])->not->toBe('split');
    }
});

test('при рисовании раскладка сверяется с числом пунктов', function () {
    // Колонки рассчитаны до 4 пунктов: после правок в редакторе их 6
    expect(LayoutVariants::bullets(['variant' => 'columns', 'bullets' => bulletsOf(6)]))->toBe('list')
        ->and(LayoutVariants::bullets(['variant' => 'columns', 'bullets' => bulletsOf(3)]))->toBe('columns')
        // Старые презентации без поля и мусор в поле — обычный список
        ->and(LayoutVariants::bullets(['bullets' => bulletsOf(3)]))->toBe('list')
        ->and(LayoutVariants::bullets(['variant' => 'zzz', 'bullets' => bulletsOf(3)]))->toBe('list')
        ->and(LayoutVariants::cover(['variant' => 'split'], false))->toBe('plain')
        ->and(LayoutVariants::cover([], true))->toBe('photo');
});

test('итог: тёмный или пополам, пополам — только с тезисами', function () {
    $result = LayoutVariants::assign([['layout' => 'closing', 'heading' => 'Итог', 'bullets' => bulletsOf(3)]], 5);

    expect($result[0]['variant'])->toBeIn(LayoutVariants::CLOSINGS)
        ->and(LayoutVariants::closing(['variant' => 'split', 'bullets' => bulletsOf(3)]))->toBe('split')
        ->and(LayoutVariants::closing(['variant' => 'split', 'bullets' => []]))->toBe('dark')
        ->and(LayoutVariants::closing([]))->toBe('dark');
});

test('график по годам — столбцы или линия, кольцо не трогаем', function () {
    $years = ['layout' => 'chart', 'heading' => 'x', 'chart' => [
        'type' => 'column', 'labels' => ['2021', '2022', '2023', '2024'],
        'series' => [['name' => '', 'values' => [1, 2, 3, 4]]],
    ]];
    $donut = ['layout' => 'chart', 'heading' => 'y', 'chart' => [
        'type' => 'donut', 'labels' => ['a', 'b', 'c'],
        'series' => [['name' => '', 'values' => [1, 2, 3]]],
    ]];

    $types = [];

    foreach (range(1, 30) as $seed) {
        $result = LayoutVariants::assign([$years, $donut], $seed);
        $types[] = $result[0]['chart']['type'];
        expect($result[1]['chart']['type'])->toBe('donut');
    }

    expect(array_unique($types))->toEqualCanonicalizing(['column', 'line']);
});

test('маркеры: чаще номера, каждый третий слайд — точки', function () {
    $slides = array_map(fn ($i) => ['layout' => 'bullets', 'heading' => "S{$i}", 'bullets' => bulletsOf(3)], range(1, 6));
    $markers = array_column(LayoutVariants::assign($slides, 0), 'marker');

    expect($markers)->toBe(['number', 'number', 'dot', 'number', 'number', 'dot']);
});

test('шаблон задаёт обложку, итог, раскладки и маркеры', function () {
    $template = ['cover' => 'split', 'closing' => 'split', 'bullets' => ['columns'], 'marker' => 'dot'];
    $slides = [
        ['layout' => 'title', 'heading' => 'Тема', 'image' => ['side' => 'cover']],
        ['layout' => 'bullets', 'heading' => 'a', 'bullets' => bulletsOf(3)],
        ['layout' => 'bullets', 'heading' => 'b', 'bullets' => bulletsOf(3)],
        ['layout' => 'closing', 'heading' => 'Итог', 'bullets' => bulletsOf(3)],
    ];

    $result = LayoutVariants::assign($slides, 0, $template);

    expect($result[0]['variant'])->toBe('split')
        ->and($result[3]['variant'])->toBe('split')
        ->and(array_column(array_slice($result, 1, 2), 'variant'))->each->toBeIn(['columns', 'list'])
        // «С точками» — чаще точки
        ->and($result[1]['marker'])->toBe('dot');
});

test('обложка «без фото» прячет картинку, а без картинки фото-шаблон рисует без фото', function () {
    expect(LayoutVariants::cover(['variant' => 'plain'], true))->toBe('plain')
        ->and(LayoutVariants::cover(['variant' => 'center-plain'], true))->toBe('center')
        ->and(LayoutVariants::hidesCoverPhoto(['variant' => 'center-plain']))->toBeTrue()
        ->and(LayoutVariants::hidesCoverPhoto(['variant' => 'center']))->toBeFalse();

    $noImage = LayoutVariants::assign([['layout' => 'title', 'heading' => 'Т']], 0, ['cover' => 'bottom']);
    expect($noImage[0]['variant'])->toBe('plain');
});
