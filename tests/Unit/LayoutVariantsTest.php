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

test('слайд с картинкой и другие вёрстки не трогаем', function () {
    $slides = [
        ['layout' => 'bullets', 'heading' => 'x', 'bullets' => bulletsOf(3), 'image' => ['side' => 'right']],
        ['layout' => 'quote', 'heading' => 'y'],
    ];

    $result = LayoutVariants::assign($slides, 1);

    expect($result[0])->not->toHaveKey('variant')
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
