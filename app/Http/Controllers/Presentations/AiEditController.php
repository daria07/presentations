<?php

namespace App\Http\Controllers\Presentations;

use App\Enums\PresentationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Presentations\UpdateOutlineRequest;
use App\Jobs\EditWithAi;
use App\Jobs\RedrawImage;
use App\Jobs\RenderPresentation;
use App\Models\AiEdit;
use App\Models\Presentation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * Правки через ИИ из редактора.
 *
 * Правка применяется не к сохранённой версии, а к черновику, который
 * сейчас в редакторе: человек мог что-то поменять и не сохранить.
 * Результат — предложение: редактор подставляет его в черновик, а
 * сохраняет (или отменяет) уже человек.
 *
 * Сколько правок на презентацию — по тарифу (User::aiEditsLimit).
 * Считаются начатые и удачные; неудачные — нет.
 */
class AiEditController extends Controller
{
    public function store(Request $request, Presentation $presentation): JsonResponse
    {
        $this->authorize('update', $presentation);
        $this->expireStale($presentation);

        $request->validate([
            'instruction' => ['required', 'string', 'min:3', 'max:1000'],
            'slide' => ['nullable', 'integer', 'min:0', 'max:29'],
        ], [
            'instruction.required' => 'Напишите, что поправить.',
            'instruction.min' => 'Напишите, что поправить.',
            'instruction.max' => 'Просьба длинновата — до 1000 знаков.',
        ]);

        $draft = Validator::make(
            $request->only(['title', 'subtitle', 'slides']),
            UpdateOutlineRequest::outlineRules(draft: true),
        )->validate();

        $limit = $request->user()->aiEditsLimit();
        $used = $this->used($presentation);

        if ($used >= $limit) {
            return response()->json([
                'message' => "Правки через ИИ для этой презентации закончились: {$limit} из {$limit}.",
            ], 429);
        }

        if ($presentation->aiEdits()->where('status', AiEdit::PENDING)->exists()) {
            return response()->json(['message' => 'Предыдущая правка ещё в работе.'], 409);
        }

        $edit = $presentation->aiEdits()->create([
            'user_id' => $request->user()->id,
            'instruction' => trim((string) $request->input('instruction')),
            'slide_index' => $request->input('slide'),
            'source' => [
                'title' => $draft['title'] ?? '',
                'subtitle' => $draft['subtitle'] ?? null,
                // Сырой черновик, а не проверенный: в проверенном теряются
                // поля, которых нет в правилах (variant, marker у старых)
                'slides' => array_values((array) $request->input('slides')),
            ],
            'status' => AiEdit::PENDING,
        ]);

        EditWithAi::dispatch($edit);

        return response()->json([
            'id' => $edit->id,
            'left' => max(0, $limit - $used - 1),
            'limit' => $limit,
        ], 202);
    }

    public function show(Presentation $presentation, AiEdit $aiEdit): JsonResponse
    {
        $this->authorize('update', $presentation);
        $this->expireStale($presentation);

        abort_unless($aiEdit->presentation_id === $presentation->id, 404);

        $limit = request()->user()->aiEditsLimit();

        return response()->json([
            'status' => $aiEdit->status,
            // Какому слайду картинка, если правка — про картинку
            'slide' => $aiEdit->slide_index,
            'result' => $aiEdit->status === AiEdit::DONE ? $aiEdit->result : null,
            'error' => $aiEdit->error,
            'reply' => $aiEdit->reply,
            'left' => max(0, $limit - $this->used($presentation)),
            'limit' => $limit,
        ]);
    }

    /**
     * Нарисовать картинку к слайду заново (или впервые): по описанию
     * человека, а без него — по прежней сцене или заголовку слайда.
     * Считается правкой через ИИ.
     */
    public function image(Request $request, Presentation $presentation): JsonResponse
    {
        $this->authorize('update', $presentation);
        $this->expireStale($presentation);

        $data = $request->validate([
            'slide' => ['required', 'integer', 'min:0', 'max:39'],
            // draw — нарисовать новую, edit — поправить нынешнюю по просьбе
            'mode' => ['nullable', 'string', 'in:draw,edit'],
            'request' => ['nullable', 'string', 'max:500'],
            'scene' => ['nullable', 'string', 'max:500'],
            'previous' => ['nullable', 'string', 'max:2000'],
            'heading' => ['nullable', 'string', 'max:300'],
            'side' => ['nullable', 'string', 'in:left,right,cover,background'],
            'format' => ['nullable', 'string', 'in:square,portrait'],
        ]);

        $editing = ($data['mode'] ?? 'draw') === 'edit';
        $wish = trim((string) ($data['request'] ?? ''));
        // Что сейчас на картинке слайда: её и правим
        $current = $presentation->outline['slides'][(int) $data['slide']]['image'] ?? null;
        $currentPath = is_array($current) ? (string) ($current['path'] ?? '') : '';

        if ($editing && $wish === '') {
            return response()->json(['message' => 'Напишите, что поменять на картинке.'], 422);
        }

        if ($editing && $currentPath === '') {
            return response()->json(['message' => 'На слайде нет картинки — её можно нарисовать заново.'], 422);
        }

        $scene = trim((string) ($data['scene'] ?? ''))
            ?: trim((string) ($data['previous'] ?? ''))
            ?: trim((string) ($data['heading'] ?? ''));

        if ($scene === '' && ! $editing) {
            return response()->json(['message' => 'Опишите, что нарисовать.'], 422);
        }

        $limit = $request->user()->aiEditsLimit();
        $used = $this->used($presentation);

        if ($used >= $limit) {
            return response()->json([
                'message' => "Правки через ИИ для этой презентации закончились: {$limit} из {$limit}.",
            ], 429);
        }

        if ($presentation->aiEdits()->where('status', AiEdit::PENDING)->exists()) {
            return response()->json(['message' => 'Предыдущая правка ещё в работе.'], 409);
        }

        $side = $data['side'] ?? 'right';

        $edit = $presentation->aiEdits()->create([
            'user_id' => $request->user()->id,
            'instruction' => $editing ? 'Поправить картинку: '.$wish : 'Картинка: '.$scene,
            'slide_index' => (int) $data['slide'],
            'source' => [
                ...($editing ? ['mode' => 'edit', 'request' => $wish, 'path' => $currentPath] : []),
                'scene' => $scene,
                'side' => $side,
                // Обложка и фон — во весь слайд, горизонталь
                'format' => in_array($side, ['cover', 'background'], true) ? 'cover' : ($data['format'] ?? 'square'),
            ],
            'status' => AiEdit::PENDING,
        ]);

        RedrawImage::dispatch($edit);

        return response()->json([
            'id' => $edit->id,
            'left' => max(0, $limit - $used - 1),
            'limit' => $limit,
        ], 202);
    }

    /**
     * Переписка с ИИ для чата на странице презентации: просьбы и ответы,
     * старые сверху. Очищенное не показываем.
     */
    public function index(Request $request, Presentation $presentation): JsonResponse
    {
        $this->authorize('update', $presentation);
        $this->expireStale($presentation);

        $limit = $request->user()->aiEditsLimit();

        $messages = $presentation->aiEdits()
            ->whereNull('hidden_at')
            ->orderBy('id')
            ->limit(100)
            ->get()
            ->map(fn (AiEdit $edit) => [
                'id' => $edit->id,
                'instruction' => $edit->instruction,
                'slide' => $edit->slide_index,
                'status' => $edit->status,
                'reply' => $edit->reply,
                'error' => $edit->error,
                'at' => $edit->created_at?->toIso8601String(),
                // Применена ли правка к презентации: страница сохраняет её
                // результат и называет правку — тогда и появляется версия «до».
                // Не применена — страницу закрыли, пока ИИ думал
                'applied' => $edit->version_id !== null,
                // Применить позже можно только свежую: старый результат
                // собран по давно изменившимся слайдам и затёр бы правки
                'canApply' => $edit->status === AiEdit::DONE && $edit->version_id === null
                    && $edit->created_at?->gt(now()->subHour()) === true,
                // Вернуть можно, если правку сохранили и версия «до» ещё жива
                'canRevert' => $edit->status === AiEdit::DONE && $edit->version_id !== null
                    && $presentation->versions()->whereKey($edit->version_id)->exists(),
            ]);

        return response()->json([
            'messages' => $messages,
            'left' => max(0, $limit - $this->used($presentation)),
            'limit' => $limit,
        ]);
    }

    /** «Вернуть как было»: презентация до этой правки, текущая — в историю */
    public function revert(Presentation $presentation, AiEdit $aiEdit): JsonResponse
    {
        $this->authorize('update', $presentation);

        abort_unless($aiEdit->presentation_id === $presentation->id, 404);

        $version = $aiEdit->version_id
            ? $presentation->versions()->whereKey($aiEdit->version_id)->first()
            : null;

        if ($version === null) {
            return response()->json(['message' => 'Эту правку уже не вернуть: её версия ушла из истории.'], 410);
        }

        $presentation->rememberVersion('restore');
        $presentation->update([
            'outline' => $version->outline,
            'title' => $version->outline['title'] ?? $presentation->title,
            'status' => PresentationStatus::Generating,
        ]);
        $presentation->pruneImages();

        RenderPresentation::dispatch($presentation);

        return response()->json([
            'outline' => $presentation->outline,
            'undoCount' => $presentation->history()->count(),
            'redoCount' => $presentation->redos()->count(),
        ]);
    }

    /** «Очистить»: переписка пропадает из чата, но в лимите правки остаются */
    public function clear(Presentation $presentation): JsonResponse
    {
        $this->authorize('update', $presentation);

        $presentation->aiEdits()->whereNull('hidden_at')
            ->where('status', '!=', AiEdit::PENDING)
            ->update(['hidden_at' => now()]);

        return response()->json(['ok' => true]);
    }

    /**
     * Правка, которая висит «в работе» дольше, чем живёт её задача, уже
     * не завершится: обработчик очереди перезапустили или он упал. Такую
     * помечаем неудачной — иначе чат крутит «Правлю…» вечно, а новая
     * просьба упирается в «предыдущая ещё в работе». В лимит она не идёт.
     */
    private function expireStale(Presentation $presentation): void
    {
        $presentation->aiEdits()
            ->where('status', AiEdit::PENDING)
            ->where('created_at', '<', now()->subMinutes(8))
            ->update([
                'status' => AiEdit::FAILED,
                'error' => 'Правка не успела выполниться. Попробуйте ещё раз.',
            ]);
    }

    /** Начатые и удачные правки этой презентации */
    private function used(Presentation $presentation): int
    {
        return $presentation->aiEdits()->whereIn('status', [AiEdit::PENDING, AiEdit::DONE])->count();
    }
}
