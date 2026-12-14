<?php

namespace App\Jobs;

use App\Models\AiEdit;
use App\Services\Claude\AiEditor;
use App\Services\Claude\ClaudeException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Правка презентации через ИИ. Через очередь, а не в запросе: правка
 * всей презентации пишется до минуты, браузер и nginx столько не ждут.
 * Редактор опрашивает статус и, когда готово, показывает результат.
 */
class EditWithAi implements ShouldQueue
{
    use Queueable;

    /*
       Человек ждёт ответа в чате: одна попытка и короткий срок. Повтор
       задачи — это ещё минуты ожидания и очередь, в которой стоит печать
       файла; при сбое пусть лучше сразу увидит ошибку и отправит заново.
       Обрывы связи и запасную модель ClaudeClient переживает и так.
    */
    public int $tries = 1;

    public int $timeout = 150;

    public function __construct(public AiEdit $edit) {}

    public function handle(): void
    {
        $edit = $this->edit;
        $source = (array) $edit->source;

        try {
            $result = AiEditor::make()->edit(
                $edit->presentation()->firstOrFail(),
                [
                    'title' => $source['title'] ?? '',
                    'subtitle' => $source['subtitle'] ?? null,
                    'slides' => array_values((array) ($source['slides'] ?? [])),
                ],
                $edit->instruction,
                $edit->slide_index,
            );
        } catch (ClaudeException $e) {
            // Временный сбой — повторит очередь; остальное — сразу ошибка
            if ($e->isRetryable() && $this->attempts() < $this->tries) {
                throw $e;
            }

            $edit->update(['status' => AiEdit::FAILED, 'error' => mb_substr($e->forUser(), 0, 500)]);

            return;
        }

        // Просьба про картинку — та же правка уходит художнику: в счёт
        // идёт один раз, страница ждёт её по тому же номеру
        if (isset($result['picture'])) {
            $this->toPicture($result['picture'], (array) ($source['slides'] ?? []), $result['reply']);

            return;
        }

        $edit->update([
            'status' => AiEdit::DONE,
            'result' => $result,
            // Ответ в чате: что сделал ИИ, и чего сделать не смог
            'reply' => trim(($result['reply'] ?? '').' '.($result['note'] ?? '')) ?: 'Готово.',
        ]);
    }

    /**
     * @param  array{slide: int, action: string, request: string}  $picture
     * @param  array<int, mixed>  $slides  черновик, по которому правили
     */
    private function toPicture(array $picture, array $slides, ?string $reply): void
    {
        $slide = (array) (array_values($slides)[$picture['slide']] ?? []);
        $image = (array) ($slide['image'] ?? []);
        $cover = ($slide['layout'] ?? null) === 'title' || ($image['side'] ?? null) === 'background';
        $editing = $picture['action'] === 'edit' && filled($image['path'] ?? null);

        $this->edit->update([
            'slide_index' => $picture['slide'],
            'reply' => $reply,
            'source' => [
                ...($editing ? ['mode' => 'edit', 'request' => $picture['request'], 'path' => $image['path']] : []),
                'scene' => $editing ? (string) ($image['scene'] ?? '') : $picture['request'],
                'side' => ($slide['layout'] ?? null) === 'title' ? 'cover' : ($image['side'] ?? 'right'),
                'format' => $cover ? 'cover' : (($image['format'] ?? null) === 'portrait' ? 'portrait' : 'square'),
            ],
        ]);

        RedrawImage::dispatch($this->edit);
    }

    public function failed(Throwable $e): void
    {
        $this->edit->update([
            'status' => AiEdit::FAILED,
            'error' => 'Не получилось внести правку. Попробуйте ещё раз — эта попытка не считается.',
        ]);
    }
}
