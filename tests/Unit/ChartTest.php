<?php

use App\Services\Deck\Chart;

test('числа разбираются из строк, как их пишут люди и модель', function () {
    expect(Chart::number('12,5'))->toBe(12.5)
        ->and(Chart::number('1 200'))->toBe(1200.0)
        ->and(Chart::number('34%'))->toBe(34.0)
        ->and(Chart::number('−7'))->toBe(-7.0)
        ->and(Chart::number(3))->toBe(3.0)
        ->and(Chart::number('нет данных'))->toBeNull()
        ->and(Chart::number(null))->toBeNull();
});

test('ряды подгоняются под число подписей, пустые ряды выбрасываются', function () {
    $chart = Chart::normalize([
        'type' => 'column',
        'labels' => ['2022', '2023', '2024'],
        'series' => [
            ['name' => 'Выручка', 'values' => [10, '12,5']],
            ['name' => 'Пусто', 'values' => [null, 'x', '']],
        ],
    ]);

    expect($chart['series'])->toHaveCount(1)
        ->and($chart['series'][0]['values'])->toBe([10.0, 12.5, null])
        ->and($chart['unit'])->toBe('');
});

test('без данных графика нет', function () {
    expect(Chart::normalize(null))->toBeNull()
        ->and(Chart::normalize(['labels' => ['один'], 'series' => [['values' => [1]]]]))->toBeNull()
        ->and(Chart::normalize(['labels' => ['a', 'b'], 'series' => []]))->toBeNull();
});

test('кольцо: один ряд, лишние доли — в «Другое», неизвестный вид — столбцы', function () {
    $chart = Chart::normalize([
        'type' => 'donut',
        'labels' => ['a', 'b', 'c', 'd', 'e', 'f', 'g', 'h'],
        'series' => [
            ['name' => '', 'values' => [30, 20, 15, 10, 10, 5, 5, 5]],
            ['name' => 'второй', 'values' => [1, 2, 3, 4, 5, 6, 7, 8]],
        ],
    ]);

    expect($chart['labels'])->toHaveCount(6)
        ->and($chart['labels'][5])->toBe('Другое')
        ->and($chart['series'])->toHaveCount(1)
        ->and($chart['series'][0]['values'][5])->toBe(15.0)
        ->and(Chart::normalize(['type' => 'pie3d', 'labels' => ['a', 'b'], 'series' => [['values' => [1, 2]]]])['type'])->toBe('column');
});

test('все виды рисуются в SVG и экранируют подписи', function () {
    foreach (Chart::TYPES as $type) {
        $chart = Chart::normalize([
            'type' => $type,
            'unit' => '%',
            'labels' => ['<b>один</b>', 'два', 'три'],
            'series' => [['name' => 'ряд', 'values' => [10, 30, 60]]],
        ]);

        $svg = Chart::svg($chart);

        expect($svg)->toStartWith('<svg class="chart chart--'.$type)
            ->and($svg)->toContain('&lt;b&gt;один')
            ->and($svg)->not->toContain('<b>');
    }
});

test('числа подписываются по-русски', function () {
    expect(Chart::format(1234.5, 'млн ₽'))->toBe("1\u{00A0}234,5\u{00A0}млн ₽")
        ->and(Chart::format(42, '%'))->toBe('42%')
        ->and(Chart::format(-3, ''))->toBe('−3')
        ->and(Chart::format(-0.9, ''))->toBe('−0,9')
        ->and(Chart::format(0.25, ''))->toBe('0,25');
});
