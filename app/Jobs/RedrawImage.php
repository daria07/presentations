<?php

namespace App\Jobs;

use App\Models\AiEdit;
use App\Services\Images\Illustrator;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Картинка для одного слайда по просьбе из редактора: перерисовать
 * или нарисовать новую. Учитывается как правка через ИИ (AiEdit):
 * у неё тот же лимит и тот же опрос статуса.
 *
 * В source — что рисовать: {scene, format, side}. В result — новая
 * картинка {path, scene, format, side}; в структуру её кладёт
 * страница, сохраняя черновик, — как и правки текста.
 */
class RedrawImage implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 280;

    public function __construct(public AiEdit $edit) {}

    public function handle(Illustrator $illustrator): void
    {
        $edit = $this->edit;
        $source = (array) $edit->source;
        $scene = trim((string) ($source['scene'] ?? ''));
        $format = in_array($source['format'] ?? null, ['cover', 'portrait'], true) ? (string) $source['format'] : 'square';

        $path = $scene === '' ? null : $illustrator->drawOne(
            $edit->presentation()->firstOrFail(),
            (int) $edit->slide_index,
            $scene,
            $format,
        );

        if ($path === null) {
            $edit->update([
                'status' => AiEdit::FAILED,
                'error' => 'Не получилось нарисовать картинку. Попробуйте описать её иначе.',
            ]);

            return;
        }

        $edit->update([
            'status' => AiEdit::DONE,
            'reply' => 'Нарисовала новую картинку для слайда '.((int) $edit->slide_index + 1).'.',
            'result' => [
                'image' => [
                    'path' => $path,
                    'scene' => $scene,
                    'side' => $source['side'] ?? 'right',
                    ...($format === 'portrait' ? ['format' => 'portrait'] : []),
                ],
            ],
        ]);
    }

    public function failed(Throwable $e): void
    {
        Log::warning('Перерисовка картинки не удалась', ['edit' => $this->edit->id, 'error' => $e->getMessage()]);

        $this->edit->update([
            'status' => AiEdit::FAILED,
            'error' => 'Не получилось нарисовать картинку. Попробуйте ещё раз.',
        ]);
    }
}
