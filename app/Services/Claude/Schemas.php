<?php

namespace App\Services\Claude;

use App\Services\Deck\Icons;

/**
 * JSON-схемы, по которым модель обязана вернуть ответ.
 */
class Schemas
{
    public static function clarifyingQuestions(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'questions' => [
                    'type' => 'array',
                    'minItems' => 2,
                    'maxItems' => 4,
                    'description' => 'Вопросы, ответы на которые сильнее всего повлияют на содержание.',
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'key' => [
                                'type' => 'string',
                                'description' => 'Короткий латинский идентификатор, например audience или depth.',
                            ],
                            'question' => [
                                'type' => 'string',
                                'description' => 'Вопрос на русском, одно предложение.',
                            ],
                            'options' => [
                                'type' => 'array',
                                'minItems' => 2,
                                'maxItems' => 4,
                                'items' => ['type' => 'string'],
                                'description' => 'Готовые варианты ответа, коротко.',
                            ],
                        ],
                        'required' => ['key', 'question', 'options'],
                    ],
                ],
            ],
            'required' => ['questions'],
        ];
    }

    /**
     * Конспект темы: то, что модель продумывает до разбивки по слайдам.
     *
     * Разделы заданы отдельными полями, а не одним куском текста:
     * так модель обязана пройти по каждому, а не ограничиться тем,
     * что первым пришло в голову.
     *
     * @return array<string, mixed>
     */
    public static function brief(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'thesis' => [
                    'type' => 'string',
                    'description' => 'Главная мысль всей презентации, одно предложение. Не тема, а утверждение, ради которого она существует.',
                ],
                'audience' => [
                    'type' => 'string',
                    'description' => 'Кто слушает и что уже знает. Одно предложение.',
                ],
                'arc' => [
                    'type' => 'string',
                    'description' => 'Как разворачивается рассказ: с чего начинаем, через что ведём, чем заканчиваем. Два-три предложения.',
                ],
                'points' => [
                    'type' => 'array',
                    'minItems' => 5,
                    'maxItems' => 14,
                    'description' => 'Содержательные блоки будущих слайдов. Больше, чем слайдов: лишнее потом отсеется.',
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'title' => [
                                'type' => 'string',
                                'description' => 'О чём блок, коротко.',
                            ],
                            'substance' => [
                                'type' => 'string',
                                'description' => 'Что конкретно тут говорится: механизм, причина, пример, следствие. Три-пять предложений, по существу, без общих слов.',
                            ],
                            'specifics' => [
                                'type' => 'array',
                                'maxItems' => 6,
                                'items' => ['type' => 'string'],
                                'description' => 'Конкретика: числа, даты, имена, названия, примеры. Только то, в чём уверен. Пустой массив, если уверенного нет.',
                            ],
                            'sources' => [
                                'type' => 'array',
                                'maxItems' => 5,
                                'items' => ['type' => 'integer'],
                                'description' => 'Номера источников, на которые опирается блок. Пустой массив, если источников не прислали.',
                            ],
                        ],
                        'required' => ['title', 'substance'],
                    ],
                ],
                'avoid' => [
                    'type' => 'array',
                    'maxItems' => 5,
                    'items' => ['type' => 'string'],
                    'description' => 'Банальности и общие места, которые на этой теме напрашиваются и которых надо избежать.',
                ],
                'uncertain' => [
                    'type' => 'array',
                    'maxItems' => 6,
                    'items' => ['type' => 'string'],
                    'description' => 'Утверждения, в которых не уверен. Их нельзя подавать как факт.',
                ],
                'image_subject' => [
                    'type' => 'string',
                    'description' => 'Главный герой картинок на английском, с узнаваемыми чертами. '
                        .'Пустая строка, если у темы нет одного героя.',
                ],
                'cover_scene' => [
                    'type' => 'string',
                    'description' => 'Фон обложки на английском, до 300 знаков: широкий план места, '
                        .'предмета или среды по теме всей презентации. Слева ляжет название, '
                        .'поэтому главное в кадре — справа, а левая половина спокойная и простая '
                        .'(небо, стена, вода, размытый фон). Без текста и надписей, без досок '
                        .'с записями, книг, экранов и других поверхностей со знаками.'
                        .' Люди в сцене — русские: так и пиши «Russian» (Russian schoolchildren, Russian family), если тема не про другую страну, народ или эпоху.',
                ],
            ],
            'required' => ['thesis', 'arc', 'points', 'image_subject', 'cover_scene'],
        ];
    }

    /**
     * Поисковые запросы для Яндекса по теме презентации.
     *
     * @return array<string, mixed>
     */
    public static function searchQueries(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'level' => [
                    'type' => 'string',
                    'enum' => ['school', 'university', 'general'],
                    'description' => 'Для кого презентация: school — школьники, university — студенты '
                        .'и специалисты, general — все остальные (работа, доклад, хобби).',
                ],
                'queries' => [
                    'type' => 'array',
                    'minItems' => 1,
                    'maxItems' => 3,
                    'items' => ['type' => 'string'],
                    'description' => 'Три поисковых запроса на русском, по 3–8 слов: обзор всей темы и две разные, не пересекающиеся её части.',
                ],
                'textbook' => [
                    'type' => 'string',
                    'description' => 'Поисковый запрос для учебника или автора, которого человек сам '
                        .'назвал («по Егиазаряну», «по учебнику Торкунова»): «Егиазарян травматология '
                        .'и ортопедия учебник». Пустая строка, если учебник не назван.',
                ],
            ],
            'required' => ['level', 'queries', 'textbook'],
        ];
    }

    public static function outline(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'title' => [
                    'type' => 'string',
                    'description' => 'Название презентации, до 60 знаков.',
                ],
                'subtitle' => [
                    'type' => 'string',
                    'description' => 'Подзаголовок для титульного слайда.',
                ],
                'image_subject' => [
                    'type' => 'string',
                    'description' => 'Главный герой всех картинок на английском, с узнаваемыми '
                        .'чертами: «white standard poodle with a curly coat», «Peter the Great, '
                        .'tall man with a small moustache, early 18th-century green coat». '
                        .'Пустая строка, если у темы нет одного героя (например, «налоги»).',
                ],
                'cover_scene' => [
                    'type' => 'string',
                    'description' => 'Фон обложки: сцена для фотографии на английском, '
                        .'до 300 знаков. Широкий план, без людей крупным планом, '
                        .'без текста и надписей.'
                        .' Люди в сцене — русские: так и пиши «Russian» (Russian schoolchildren, Russian family), если тема не про другую страну, народ или эпоху.',
                ],
                'slides' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'layout' => [
                                'type' => 'string',
                                'enum' => [
                                    'title', 'bullets', 'stats', 'timeline',
                                    'quote', 'comparison', 'process', 'matrix',
                                    'bignumber', 'chart', 'closing',
                                ],
                                'description' => 'Тип вёрстки. bullets — перечисление; '
                                    .'stats — несколько чисел; bignumber — одно число, '
                                    .'которое стоит выделить; timeline — события по годам; '
                                    .'process — этапы, идущие один за другим; '
                                    .'comparison — два подхода рядом; matrix — четыре '
                                    .'категории по двум осям; quote — цитата; '
                                    .'chart — график по ряду настоящих чисел.',
                            ],
                            'heading' => [
                                'type' => 'string',
                                'description' => 'Заголовок слайда, до 50 знаков.',
                            ],
                            'subheading' => [
                                'type' => 'string',
                                'description' => 'Необязательный подзаголовок.',
                            ],
                            'bullets' => [
                                'type' => 'array',
                                // Четыре, а не пять: пятый пункт с длинным
                                // описанием не влезает в высоту слайда
                                'maxItems' => 4,
                                'description' => 'Для bullets, comparison, process и matrix. '
                                    .'В comparison ровно два, в matrix ровно четыре.',
                                'items' => [
                                    'type' => 'object',
                                    'properties' => [
                                        'title' => ['type' => 'string'],
                                        'text' => [
                                            'type' => 'string',
                                            'description' => 'Одно предложение до 120 знаков: '
                                                .'высота слайда фиксирована, лишнее обрежется.',
                                        ],
                                        'icon' => [
                                            'type' => 'string',
                                            // none в словаре нужен, чтобы поле можно было
                                            // сделать обязательным: необязательные поля
                                            // модель систематически пропускает
                                            'enum' => [...Icons::names(), 'none'],
                                            'description' => 'Пиктограмма по смыслу пункта. '
                                                .'Если ничего не подходит — none.',
                                        ],
                                    ],
                                    'required' => ['title', 'text', 'icon'],
                                ],
                            ],
                            'stats' => [
                                'type' => 'array',
                                'maxItems' => 4,
                                'description' => 'Для stats, timeline и bignumber: число или год '
                                    .'плюс подпись. В bignumber ровно один, значение — до 8 знаков.',
                                'items' => [
                                    'type' => 'object',
                                    'properties' => [
                                        'value' => ['type' => 'string'],
                                        'label' => ['type' => 'string'],
                                    ],
                                    'required' => ['value', 'label'],
                                ],
                            ],
                            'quote' => [
                                'type' => 'object',
                                'description' => 'Для layout quote.',
                                'properties' => [
                                    'text' => ['type' => 'string'],
                                    'author' => ['type' => 'string'],
                                ],
                                'required' => ['text', 'author'],
                            ],
                            'chart' => [
                                'type' => 'object',
                                'description' => 'Только для layout chart.',
                                'properties' => [
                                    'type' => [
                                        'type' => 'string',
                                        'enum' => ['column', 'bar', 'line', 'donut'],
                                        'description' => 'column — столбцы: сравнить величины по '
                                            .'категориям или годам; bar — горизонтальные полосы: '
                                            .'то же, когда подписи длинные (страны, компании); '
                                            .'line — изменение во времени, от четырёх точек; '
                                            .'donut — доли одного целого, сумма около 100%.',
                                    ],
                                    'unit' => [
                                        'type' => 'string',
                                        'description' => 'Единица значений: «%», «млн ₽», «тыс. чел.», '
                                            .'«°C». Пустая строка, если это просто количество.',
                                    ],
                                    'labels' => [
                                        'type' => 'array',
                                        'maxItems' => 8,
                                        'description' => 'Подписи по оси или долей: годы, месяцы, '
                                            .'названия. От двух до восьми, до 25 знаков каждая.',
                                        'items' => ['type' => 'string'],
                                    ],
                                    'series' => [
                                        'type' => 'array',
                                        'maxItems' => 3,
                                        'description' => 'Ряды значений, по одному числу на каждую '
                                            .'подпись. Обычно один ряд; два-три — только чтобы '
                                            .'сравнить (план и факт, две страны). У donut ровно один.',
                                        'items' => [
                                            'type' => 'object',
                                            'properties' => [
                                                'name' => ['type' => 'string'],
                                                'values' => [
                                                    'type' => 'array',
                                                    'items' => ['type' => 'number'],
                                                ],
                                            ],
                                            'required' => ['name', 'values'],
                                        ],
                                    ],
                                    'source' => [
                                        'type' => 'string',
                                        'description' => 'Откуда числа — для зрителя: организация, отчёт, '
                                            .'исследование («Росстат», «Всемирный банк»). Без слов '
                                            .'«конспект» и номеров источников. Не назван — '
                                            .'пустая строка, не придумывай.',
                                    ],
                                ],
                                'required' => ['type', 'unit', 'labels', 'series', 'source'],
                            ],
                            'notes' => [
                                'type' => 'string',
                                'description' => 'Заметки докладчика, два-три предложения.',
                            ],
                            'illustrate' => [
                                'type' => 'boolean',
                                'description' => 'true — этому слайду больше всего пойдёт картинка. '
                                    .'Только bullets (до трёх пунктов), quote, bignumber.',
                            ],
                            'scene' => [
                                'type' => 'string',
                                'description' => 'Сцена для картинки на английском, до 300 знаков, '
                                    .'для слайдов bullets, quote и bignumber; для остальных — пустая строка. '
                                    .'Конкретный предмет, место или действие, а не абстракция. '
                                    .'Без текста, надписей и логотипов.'
                                    .' Люди в сцене — русские: так и пиши «Russian» (Russian schoolchildren, Russian family), если тема не про другую страну, народ или эпоху.',
                            ],
                            'image_format' => [
                                'type' => 'string',
                                'enum' => ['square', 'portrait'],
                                'description' => 'Формат картинки: portrait — только если главный объект '
                                    .'явно высокий (дерево, человек в полный рост, башня); иначе square.',
                            ],
                        ],
                        // illustrate, scene и image_format обязательны:
                        // необязательные поля модель систематически пропускает
                        'required' => ['layout', 'heading', 'notes', 'illustrate', 'scene', 'image_format'],
                    ],
                ],
            ],
            'required' => ['title', 'image_subject', 'cover_scene', 'slides'],
        ];
    }
}
