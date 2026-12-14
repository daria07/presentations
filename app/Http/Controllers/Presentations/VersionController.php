<?php

namespace App\Http\Controllers\Presentations;

use App\Enums\PresentationStatus;
use App\Http\Controllers\Controller;
use App\Jobs\RenderPresentation;
use App\Models\Presentation;
use App\Models\PresentationVersion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * История версий презентации: список и откат.
 *
 * Версия — это структура до очередной правки (своей, ИИ или смены
 * шаблона). Откат сам становится правкой: текущая структура уходит
 * в историю, так что и откат можно отменить.
 */
class VersionController extends Controller
{
    public function index(Presentation $presentation): JsonResponse
    {
        $this->authorize('view', $presentation);

        $versions = $presentation->history()->orderByDesc('id')->get()
            ->map(fn (PresentationVersion $v) => [
                'id' => $v->id,
                'label' => $v->reasonLabel(),
                'at' => $v->created_at?->toIso8601String(),
                'title' => (string) ($v->outline['title'] ?? ''),
                'slides' => count($v->outline['slides'] ?? []),
            ])
            ->values();

        return response()->json(['versions' => $versions]);
    }

    /**
     * «Отменить» на странице презентации: шаг назад по истории, как
     * в любом редакторе. Последняя версия возвращается и уходит из
     * истории, а то, что было на экране, — в «Вернуть».
     *
     * Оформление возвращаем, только если отменяют смену шаблона: тему
     * и гамму человек выбирает отдельно, и откат текста не должен
     * перекрашивать презентацию.
     */
    public function undo(Presentation $presentation): JsonResponse
    {
        $this->authorize('update', $presentation);

        $version = $presentation->history()->orderByDesc('id')->first();

        if ($version === null) {
            return response()->json(['message' => 'Отменять больше нечего.'], 422);
        }

        $template = $version->reason === 'template';

        // Текущее — в «Вернуть»; помечаем, если это шаг со сменой шаблона
        $presentation->versions()->create([
            'outline' => $presentation->outline,
            'theme' => $presentation->theme,
            'palette' => $presentation->palette,
            'reason' => $template ? 'redo:template' : 'redo',
        ]);

        $this->apply($presentation, $version, $template);
        $version->delete();

        return $this->state($presentation);
    }

    /** «Вернуть»: шаг вперёд — обратно к отменённому */
    public function redo(Presentation $presentation): JsonResponse
    {
        $this->authorize('update', $presentation);

        $version = $presentation->redos()->orderByDesc('id')->first();

        if ($version === null) {
            return response()->json(['message' => 'Возвращать нечего.'], 422);
        }

        $template = $version->reason === 'redo:template';

        // Текущее — снова в историю, «Вернуть» при этом не обнуляем
        $presentation->rememberVersion($template ? 'template' : 'edit', keepRedo: true);

        $this->apply($presentation, $version, $template);
        $version->delete();

        return $this->state($presentation);
    }

    private function apply(Presentation $presentation, PresentationVersion $version, bool $withLook): void
    {
        $presentation->update([
            'outline' => $version->outline,
            'title' => $version->outline['title'] ?? $presentation->title,
            ...($withLook ? [
                'theme' => $version->theme ?? $presentation->theme,
                'palette' => $version->palette ?? $presentation->palette,
                // Какой шаблон был, история не помнит
                'template' => null,
            ] : []),
            'status' => PresentationStatus::Generating,
        ]);

        RenderPresentation::dispatch($presentation);
    }

    private function state(Presentation $presentation): JsonResponse
    {
        $presentation->pruneImages();

        return response()->json([
            'outline' => $presentation->outline,
            'theme' => $presentation->theme,
            'palette' => $presentation->palette,
            'template' => $presentation->template,
            'undoCount' => $presentation->history()->count(),
            'redoCount' => $presentation->redos()->count(),
        ]);
    }

    public function restore(Request $request, Presentation $presentation, PresentationVersion $version): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $presentation);

        abort_unless($version->presentation_id === $presentation->id, 404);

        // Нельзя, пока презентация ещё создаётся. Перепечатка файла после
        // правки — не помеха: структура уже есть, откат её просто заменит
        // (так же «Отменить» на странице презентации)
        $creating = $presentation->status->isPending() && empty($presentation->outline['slides']);

        if ($creating) {
            if ($request->wantsJson()) {
                return response()->json(['message' => 'Презентация ещё печатается — откатить можно через минуту.'], 409);
            }

            return back()->with('toast', [
                'type' => 'info',
                'message' => 'Презентация ещё печатается — откатить можно через минуту.',
            ]);
        }

        $presentation->rememberVersion('restore');

        $presentation->update([
            'outline' => $version->outline,
            'title' => $version->outline['title'] ?? $presentation->title,
            'theme' => $version->theme ?? $presentation->theme,
            'palette' => $version->palette ?? $presentation->palette,
            'status' => PresentationStatus::Generating,
        ]);

        RenderPresentation::dispatch($presentation);

        // Страница презентации возвращает версию без перезагрузки
        if ($request->wantsJson()) {
            return $this->state($presentation);
        }

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Вернули прежнюю версию. Печатаем файл заново.',
        ]);
    }
}
