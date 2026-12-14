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

        // Правка готовой картинки: «сделай вечер», «убери людей»
        if (($source['mode'] ?? null) === 'edit') {
            $this->editExisting($illustrator, $source, $scene, $format);

            return;
        }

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

    /**
     * @param  array<string, mixed>  $source  {mode: edit, path, request, scene, side, format}
     */
    private function editExisting(Illustrator $illustrator, array $source, string $scene, string $format): void
    {
        $edit = $this->edit;
        $request = trim((string) ($source['request'] ?? ''));

        $result = $request === '' ? null : $illustrator->editOne(
            $edit->presentation()->firstOrFail(),
            (int) $edit->slide_index,
            (string) ($source['path'] ?? ''),
            $scene,
            $request,
            $format,
        );

        if ($result === null) {
            $edit->update([
                'status' => AiEdit::FAILED,
                'error' => 'Не получилось поправить картинку. Попробуйте описать иначе.',
            ]);

            return;
        }

        $edit->update([
            'status' => AiEdit::DONE,
            'reply' => 'Поправила картинку на слайде '.((int) $edit->slide_index + 1).'.',
            'result' => [
                'image' => [
                    'path' => $result['path'],
                    'scene' => $result['scene'],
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
