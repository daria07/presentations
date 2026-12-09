<?php

namespace App\Http\Controllers\Presentations;

use App\Http\Controllers\Controller;
use App\Models\Presentation;
use App\Services\Deck\DeckRenderer;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Презентация по публичной ссылке — открывается без входа в аккаунт.
 *
 * /p/{token} — страница показа: слайды во всё окно, листание стрелками
 * и кликером, кнопка «На весь экран». Так ссылку можно открыть на
 * компьютере у проектора и сразу выступать, а не воевать со смотрелкой
 * PDF, которая в каждом браузере разворачивается по-своему.
 * /p/{token}/slides — вёрстка слайдов для этой страницы.
 * /p/{token}/pdf — сам файл, для скачивания.
 */
class PublicPresentationController extends Controller
{
    public function show(string $token): InertiaResponse
    {
        $presentation = $this->find($token);

        return Inertia::render('presentations/Public', [
            'title' => $presentation->title ?: $presentation->topic,
            'slidesUrl' => route('presentations.public.slides', $token)
                .'?v='.($presentation->updated_at->timestamp ?? 0),
            'pdfUrl' => route('presentations.public.pdf', $token),
            'theme' => $presentation->theme ?? config('deck.default_theme'),
            'palette' => $presentation->palette ?? config('deck.default_palette'),
            'deckStyle' => config('deck.themes.'.($presentation->theme ?? config('deck.default_theme')).'.style'),
        ]);
    }

    public function slides(string $token, DeckRenderer $renderer): Response
    {
        $presentation = $this->find($token);

        abort_unless(filled($presentation->outline['slides'] ?? null), 404);

        return response($renderer->html(
            $presentation,
            $presentation->theme,
            forScreen: true,
            palette: $presentation->palette,
        ))
            ->header('Content-Type', 'text/html; charset=utf-8')
            // Адрес меняется с каждой перепечаткой (?v=), поэтому кэш
            // безопасен и экономит повторную загрузку на показе
            ->header('Cache-Control', 'public, max-age=300');
    }

    public function pdf(string $token): Response
    {
        $presentation = $this->find($token);

        $disk = Storage::disk(config('deck.disk'));
        $name = ($presentation->title ?: 'presentation').'.pdf';

        // Встроенная смотрелка PDF не качает файл целиком: переход по
        // миниатюре — это запрос куска через заголовок Range. Потоковый
        // ответ такого не умеет, и навигация начинает промахиваться.
        // BinaryFileResponse отдаёт диапазоны сам.
        if (method_exists($disk, 'path')) {
            $path = $disk->path($presentation->file_path);

            if (is_file($path)) {
                $response = new BinaryFileResponse($path);
                $response->headers->set('Content-Type', 'application/pdf');
                $response->setContentDisposition('inline', $name, 'presentation.pdf');
                $response->setAutoLastModified();

                return $response;
            }
        }

        // Запасной путь для хранилищ без локального пути
        return $disk->response($presentation->file_path, $name, [
            'Content-Type' => 'application/pdf',
            'Content-Length' => $disk->size($presentation->file_path),
            'Accept-Ranges' => 'bytes',
        ]);
    }

    private function find(string $token): Presentation
    {
        $presentation = Presentation::where('share_token', $token)->firstOrFail();

        // Публичной ссылки у бесплатной версии нет
        abort_unless($presentation->isReady() && ! $presentation->isLocked(), 404);

        return $presentation;
    }
}
