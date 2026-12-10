<?php

namespace App\Http\Controllers\Presentations;

use App\Http\Controllers\Controller;
use App\Http\Requests\Presentations\UpdateOutlineRequest;
use App\Jobs\EditWithAi;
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

        abort_unless($aiEdit->presentation_id === $presentation->id, 404);

        $limit = request()->user()->aiEditsLimit();

        return response()->json([
            'status' => $aiEdit->status,
            'result' => $aiEdit->status === AiEdit::DONE ? $aiEdit->result : null,
            'error' => $aiEdit->error,
            'left' => max(0, $limit - $this->used($presentation)),
            'limit' => $limit,
        ]);
    }

    /** Начатые и удачные правки этой презентации */
    private function used(Presentation $presentation): int
    {
        return $presentation->aiEdits()->whereIn('status', [AiEdit::PENDING, AiEdit::DONE])->count();
    }
}
