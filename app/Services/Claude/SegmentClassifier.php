<?php

namespace App\Services\Claude;

use App\Models\Presentation;
use App\Support\Segments;
use Illuminate\Support\Collection;

/**
 * Разметка презентаций по сегментам: школьник, студент, учитель, другое.
 *
 * Только для аналитики: по теме и ответам на уточнения, пачками —
 * одна просьба к модели на несколько десятков презентаций.
 */
class SegmentClassifier
{
    public function __construct(private readonly ClaudeClient $claude) {}

    public static function make(): self
    {
        return new self(ClaudeClient::make());
    }

    /**
     * @param  Collection<int, Presentation>  $presentations
     * @return array{segments: array<int, string>, cost: int}
     */
    public function classify(Collection $presentations): array
    {
        $items = $presentations->map(fn (Presentation $p) => [
            'id' => $p->id,
            'topic' => mb_substr(trim((string) $p->topic), 0, 400),
            'answers' => collect($p->clarifications ?? [])
                ->filter(fn ($q) => is_array($q) && filled($q['answer'] ?? null))
                ->map(fn ($q) => mb_substr((string) ($q['question'] ?? ''), 0, 80).' — '.mb_substr((string) $q['answer'], 0, 120))
                ->take(6)
                ->values()
                ->all(),
        ])->values()->all();

        $result = $this->claude->structured(
            system: <<<'TXT'
            Ты размечаешь презентации сервиса для аналитики: кто, скорее
            всего, их делал. По теме и ответам на уточняющие вопросы
            выбери один сегмент:

            - school — школьник (5–11 класс) делает доклад, проект или
              выступление для урока. Школьная тема и аудитория «N класс»
              без признаков учителя — это school.
            - teacher — учитель или педагог делает материал для своих
              учеников, коллег или родителей: урок, классный час,
              родительское собрание, педсовет, методическое объединение,
              открытый урок, внеурочное занятие, «для учеников», «объяснить
              детям», «проверочная», презентация к уроку по программе.
            - student — студент вуза или колледжа: семинар, курсовая,
              защита, ВКР, диплом, доклад для преподавателя, «студенты».
            - other — работа, бизнес, продажи, личные и прочие цели.

            Если признаков мало, выбирай самый вероятный вариант, а не other.
            Верни сегмент для каждого id из списка.
            TXT,
            prompt: json_encode($items, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) ?: '[]',
            schema: [
                'type' => 'object',
                'properties' => [
                    'items' => [
                        'type' => 'array',
                        'items' => [
                            'type' => 'object',
                            'properties' => [
                                'id' => ['type' => 'integer'],
                                'segment' => ['type' => 'string', 'enum' => array_keys(Segments::LABELS)],
                            ],
                            'required' => ['id', 'segment'],
                        ],
                    ],
                ],
                'required' => ['items'],
            ],
            toolName: 'segments',
            toolDescription: 'Сегмент для каждой презентации.',
            maxTokens: 4000,
        );

        $known = array_flip($presentations->pluck('id')->all());
        $segments = [];

        foreach ((array) ($result->data['items'] ?? []) as $row) {
            $id = (int) ($row['id'] ?? 0);
            $segment = (string) ($row['segment'] ?? '');

            if (isset($known[$id], Segments::LABELS[$segment])) {
                $segments[$id] = $segment;
            }
        }

        return ['segments' => $segments, 'cost' => $result->cost];
    }
}
