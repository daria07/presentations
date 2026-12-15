<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PresentationStatus;
use App\Http\Controllers\Controller;
use App\Models\Presentation;
use App\Services\Deck\DeckRenderer;
use App\Services\Deck\LayoutVariants;
use App\Services\Deck\Templates;
use App\Support\StressDeck;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Галерея шаблонов: одна и та же презентация во всех шаблонах рядом.
 * Новые дизайны принимаем глазами — здесь видно, держит ли шаблон
 * настоящие тексты и «злые» данные (StressDeck).
 *
 * Ничего не сохраняет: шаблон применяется к копии в памяти.
 */
class TemplateGalleryController extends Controller
{
    public function index(Request $request): Response
    {
        $source = $this->source($request);

        return Inertia::render('admin/Templates', [
            'templates' => array_map(fn (array $t) => [
                'key' => $t['key'], 'name' => $t['name'], 'note' => $t['note'],
                'theme' => $t['theme'], 'palette' => $t['palette'],
            ], Templates::forUi()),
            'source' => [
                'presentation' => $source?->id,
                'title' => $source?->outline['title'] ?? $source?->title,
                'stress' => $source === null,
            ],
            'recent' => Presentation::query()
                ->where('status', PresentationStatus::Ready)
                ->whereNotNull('outline')
                ->latest('id')
                ->limit(30)
                ->get(['id', 'title', 'topic'])
                ->map(fn (Presentation $p) => ['id' => $p->id, 'title' => (string) ($p->title ?: $p->topic)])
                ->values(),
        ]);
    }

    /** HTML презентации в выбранном шаблоне — для просмотра в галерее */
    public function preview(Request $request, string $template, DeckRenderer $renderer): HttpResponse
    {
        $config = Templates::find($template);

        abort_if($config === null, 404);

        $source = $this->source($request);
        $copy = $source !== null ? $source->replicate() : new Presentation(['topic' => 'Проверка шаблона']);
        // Тот же id — чтобы нашлись картинки презентации (imageDir)
        $copy->id = $source->id ?? 0;

        $outline = $source !== null ? (array) $source->outline : StressDeck::outline();
        $outline['slides'] = LayoutVariants::assign(
            array_values((array) ($outline['slides'] ?? [])),
            (int) $copy->id,
            $config,
            charts: false,
        );

        // Только в памяти: copy никогда не сохраняется
        $copy->outline = $outline;
        $copy->template = $template;
        // Без водяного знака пробной версии — смотрим сам дизайн
        $copy->unlocked_at = Carbon::now();

        return response($renderer->html($copy, $config['theme'], forScreen: true, palette: $config['palette']))
            ->header('Content-Type', 'text/html; charset=utf-8')
            ->header('Cache-Control', 'no-store');
    }

    /** Чья презентация: ?presentation=ID, без него — «злая» StressDeck */
    private function source(Request $request): ?Presentation
    {
        $id = $request->integer('presentation');

        return $id > 0
            ? Presentation::query()->whereKey($id)->whereNotNull('outline')->firstOrFail()
            : null;
    }
}
