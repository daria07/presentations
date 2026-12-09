<?php

namespace App\Http\Requests\Presentations;

use App\Services\Deck\Templates;
use Illuminate\Foundation\Http\FormRequest;

class AnswerQuestionsRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'answers' => ['required', 'array'],
            'answers.*' => ['nullable', 'string', 'max:200'],
            'theme' => ['nullable', 'string', 'in:'.implode(',', array_keys(config('deck.themes')))],
            'palette' => ['nullable', 'string', 'in:'.implode(',', array_keys(config('deck.palettes')))],
            'template' => ['nullable', 'string', 'in:'.implode(',', Templates::keys())],
        ];
    }

    public function messages(): array
    {
        return [
            'answers.required' => 'Ответьте хотя бы на один вопрос.',
        ];
    }
}
