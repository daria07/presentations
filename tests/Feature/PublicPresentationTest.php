<?php

use App\Enums\PresentationStatus;
use App\Models\Presentation;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

/*
   Публичная ссылка /p/… — страница показа: слайды во всё окно, PDF
   рядом. Открывается без входа, но только у полной версии.
*/

function sharedDeck(): Presentation
{
    $presentation = Presentation::create([
        'user_id' => User::factory()->create()->id,
        'topic' => 'Пётр I',
        'title' => 'Пётр I',
        'outline' => ['title' => 'Пётр I', 'slides' => [
            ['layout' => 'title', 'heading' => 'Реформы Петра I'],
            ['layout' => 'closing', 'heading' => 'Итоги'],
        ]],
    ]);
    $presentation->forceFill([
        'status' => PresentationStatus::Ready,
        'file_path' => 'presentations/1/deck.pdf',
        'unlocked_at' => now(),
    ])->save();

    return $presentation;
}

test('ссылка открывает показ, а не PDF', function () {
    // Страница берёт скрипты из сборки фронтенда; тесту сборка не нужна
    $this->withoutVite();
    $presentation = sharedDeck();

    expect($presentation->shareUrl())->not->toContain('#');

    $this->get('/p/'.$presentation->share_token)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('presentations/Public')
            ->where('title', 'Пётр I')
            ->where('pdfUrl', route('presentations.public.pdf', $presentation->share_token)));
});

test('слайды для показа отдаются без входа', function () {
    $presentation = sharedDeck();

    $this->get(route('presentations.public.slides', $presentation->share_token))
        ->assertOk()
        ->assertSee('Реформы Петра I');
});

test('PDF по-прежнему доступен по ссылке', function () {
    Storage::fake(config('deck.disk'));
    $presentation = sharedDeck();
    Storage::disk(config('deck.disk'))->put($presentation->file_path, '%PDF-1.4 test');

    $this->get(route('presentations.public.pdf', $presentation->share_token))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');
});

test('у пробной версии публичного показа нет', function () {
    $presentation = sharedDeck();
    $presentation->forceFill(['unlocked_at' => null])->save();

    $this->get('/p/'.$presentation->share_token)->assertNotFound();
    $this->get(route('presentations.public.slides', $presentation->share_token))->assertNotFound();
    $this->get(route('presentations.public.pdf', $presentation->share_token))->assertNotFound();
});
