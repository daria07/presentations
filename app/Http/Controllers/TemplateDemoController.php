<?php

namespace App\Http\Controllers;

use App\Models\Presentation;
use App\Services\Deck\DeckRenderer;
use App\Services\Deck\LayoutVariants;
use App\Services\Deck\Templates;
use App\Support\DemoDeck;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Демо шаблона: /templates/{ключ} — живые слайды демо-презентации в этом
 * шаблоне. Сюда ведут карточки шаблонов на лендинге: сначала посмотреть,
 * потом «Выбрать этот шаблон». Лендинг открывает её во всплывающем
 * окне (?embed=1). Открыто всем, ничего не сохраняет —
 * презентация собирается в памяти, как в админской галерее шаблонов.
 */
class TemplateDemoController extends Controller
{
    public function show(Request $request, string $template): InertiaResponse
    {
        $config = $this->config($template);

        return Inertia::render('templates/Demo', [
            // ?embed=1 — страница открыта в окне на лендинге: без шапки сайта
            'embed' => $request->boolean('embed'),
            'template' => [
                'key' => $template,
                'name' => $config['name'],
                'note' => $config['note'],
            ],
            // Версия в адресе: поменяли шаблоны или демо — кэш браузера не мешает
            'slidesUrl' => route('templates.demo.slides', $template).'?v='.$this->version(),
            'theme' => $config['theme'],
            'palette' => $config['palette'],
            'deckStyle' => config('deck.themes.'.$config['theme'].'.style'),
        ]);
    }

    public function slides(string $template, DeckRenderer $renderer): Response
    {
        $config = $this->config($template);

        $outline = DemoDeck::outline();
        $outline['slides'] = LayoutVariants::assign($outline['slides'], 0, $config, charts: false);

        // Только в памяти: модель никогда не сохраняется
        $demo = new Presentation(['topic' => $outline['title']]);
        $demo->id = 0;
        $demo->title = $outline['title'];
        $demo->outline = $outline;
        $demo->template = $template;
        // Без водяного знака пробной версии — показываем сам дизайн
        $demo->unlocked_at = Carbon::now();

        return response($renderer->html($demo, $config['theme'], forScreen: true, palette: $config['palette']))
            ->header('Content-Type', 'text/html; charset=utf-8')
            ->header('Cache-Control', 'public, max-age=300');
    }

    /** @return array<string, mixed> */
    private function config(string $template): array
    {
        $config = Templates::find($template);

        abort_if($config === null, 404);

        return $config;
    }

    private function version(): int
    {
        return (int) max(
            filemtime(config_path('deck.php')) ?: 0,
            filemtime(app_path('Support/DemoDeck.php')) ?: 0,
        );
    }
}
