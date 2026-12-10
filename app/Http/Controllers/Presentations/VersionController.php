<?php

namespace App\Http\Controllers\Presentations;

use App\Enums\PresentationStatus;
use App\Http\Controllers\Controller;
use App\Jobs\RenderPresentation;
use App\Models\Presentation;
use App\Models\PresentationVersion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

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

        $versions = $presentation->versions()->orderByDesc('id')->get()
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

    public function restore(Presentation $presentation, PresentationVersion $version): RedirectResponse
    {
        $this->authorize('update', $presentation);

        abort_unless($version->presentation_id === $presentation->id, 404);

        if ($presentation->status->isPending()) {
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

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Вернули прежнюю версию. Печатаем файл заново.',
        ]);
    }
}
