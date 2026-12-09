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

test('шесть шаблонов — шесть разных обложек', function () {
    $covers = array_column(config('deck.templates'), 'cover');

    expect($covers)->toHaveCount(6)
        ->and(array_unique($covers))->toHaveCount(6)
        ->and(Templates::forUi())->toHaveCount(6);
});

test('шаблон без фото обложку не рисует', function () {
    expect(Templates::coverPhoto('minimal'))->toBeFalse()
        ->and(Templates::coverPhoto('academic'))->toBeFalse()
        ->and(Templates::coverPhoto('business'))->toBeTrue()
        // Без шаблона — как всегда, с фото
        ->and(Templates::coverPhoto(null))->toBeTrue();
});

test('смена шаблона у готовой презентации: оформление, обложка, итог, раскладки', function () {
    Queue::fake();
    $presentation = templatedDeck();

    $this->actingAs($presentation->user)
        ->post(route('presentations.template', $presentation), ['template' => 'academic'])
        ->assertRedirect();

    $presentation->refresh();
    $slides = $presentation->outline['slides'];
    $allowed = config('deck.templates.academic.bullets');

    expect($presentation->template)->toBe('academic')
        ->and($presentation->theme)->toBe('soft')
        ->and($presentation->palette)->toBe('sage')
        ->and($presentation->status)->toBe(PresentationStatus::Generating)
        ->and($slides[0]['variant'])->toBe('center-plain')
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
