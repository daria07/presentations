<?php

namespace App\Http\Requests\Presentations;

use App\Services\Deck\Chart;
use App\Services\Deck\Icons;
use App\Services\Deck\LayoutVariants;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Правка структуры приходит целиком: порядок слайдов, удаление и
 * добавление — это просто другой массив. Поэтому проверяем его
 * строго, иначе в вёрстку попадёт что угодно.
 */
class UpdateOutlineRequest extends FormRequest
{
    private const LAYOUTS = [
        'title', 'bullets', 'stats', 'timeline', 'quote',
        'comparison', 'process', 'matrix', 'bignumber', 'chart', 'closing', 'sources', 'text',
    ];

    public function rules(): array
    {
        return self::outlineRules();
    }

    /**
     * Оформление текстов: {поле: {size, color, bold, italic, underline, strike, align}}.
     *
     * @return array<string, list<string>>
     */
    private static function styleRules(string $prefix): array
    {
        return [
            $prefix => ['nullable', 'array', 'max:12'],
            $prefix.'.*' => ['nullable', 'array'],
            $prefix.'.*.size' => ['nullable', 'string', 'in:sm,md,lg,xl'],
            $prefix.'.*.color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            $prefix.'.*.bold' => ['nullable', 'boolean'],
            $prefix.'.*.italic' => ['nullable', 'boolean'],
            $prefix.'.*.underline' => ['nullable', 'boolean'],
            $prefix.'.*.strike' => ['nullable', 'boolean'],
            $prefix.'.*.align' => ['nullable', 'string', 'in:left,center,right'],
        ];
    }

    /**
     * Правила структуры — общие для сохранения и для превью.
     *
     * Черновик из редактора ($draft) проверяется так же строго по
     * форме и размеру, но допускает пустые заголовки: человек как раз
     * стёр старый и печатает новый, и превью не должно на этом замирать.
     *
     * @return array<string, array<int, string>>
     */
    public static function outlineRules(bool $draft = false): array
    {
        // Пустой — можно, отсутствующий — нет: шаблон обращается
        // к заголовку напрямую
        $required = $draft ? ['present', 'nullable'] : ['required'];

        return [
            'title' => [...$required, 'string', 'max:200'],
            'subtitle' => ['nullable', 'string', 'max:300'],

            // 30 слайдов при создании, плюс источники и немного на правку
            'slides' => ['required', 'array', 'min:1', 'max:40'],
            // Каждый слайд, пункт и показатель — именно массив: строка
            // вместо него прошла бы мимо вложенных правил и уронила бы
            // шаблон на $b['icon']
            'slides.*' => ['required', 'array'],
            'slides.*.layout' => ['required', 'string', 'in:'.implode(',', self::LAYOUTS)],
            'slides.*.heading' => [...$required, 'string', 'max:120'],
            'slides.*.subheading' => ['nullable', 'string', 'max:300'],
            'slides.*.notes' => ['nullable', 'string', 'max:1500'],
            // Текстовый слайд: абзац под заголовком
            'slides.*.body' => ['nullable', 'string', 'max:1500'],
            // Строка авторства на обложке: «Анна Петрова, 10 класс»
            'slides.*.author' => ['nullable', 'string', 'max:120'],
            // Надпись над выводом на итоговом слайде; null — «Итог», '' — без неё
            'slides.*.eyebrow' => ['nullable', 'string', 'max:40'],
            // Слайд скрыт со страницы презентации (сейчас — источники)
            'slides.*.hidden' => ['nullable', 'boolean'],
            // Раскладка внутри вёрстки (LayoutVariants)
            'slides.*.variant' => ['nullable', 'string', 'in:'.implode(',', LayoutVariants::all())],
            // Маркеры пунктов: иконки, номера, точки; none — без маркеров (этапы процесса)
            'slides.*.marker' => ['nullable', 'string', 'in:number,dot,icon,none'],

            'slides.*.bullets' => ['nullable', 'array', 'max:6'],
            'slides.*.bullets.*' => ['array'],
            'slides.*.bullets.*.title' => ['nullable', 'string', 'max:100'],
            'slides.*.bullets.*.text' => ['nullable', 'string', 'max:400'],
            'slides.*.bullets.*.icon' => ['nullable', 'string', 'in:'.implode(',', Icons::names())],
            // Значок, спрятанный при переходе на номера или точки: вернётся,
            // если снова выбрать значки
            'slides.*.bullets.*.icon_was' => ['nullable', 'string', 'in:'.implode(',', Icons::names())],

            'slides.*.stats' => ['nullable', 'array', 'max:4'],
            'slides.*.stats.*' => ['array'],
            'slides.*.stats.*.value' => ['nullable', 'string', 'max:40'],
            'slides.*.stats.*.label' => ['nullable', 'string', 'max:150'],

            'slides.*.quote' => ['nullable', 'array'],
            'slides.*.quote.text' => ['nullable', 'string', 'max:400'],
            'slides.*.quote.author' => ['nullable', 'string', 'max:120'],

            // График. Числа из полей ввода приходят строками — допускаем
            // и их: Chart::normalize при рисовании разберёт «12,5»
            'slides.*.chart' => ['nullable', 'array'],
            'slides.*.chart.type' => ['nullable', 'string', 'in:'.implode(',', Chart::TYPES)],
            'slides.*.chart.unit' => ['nullable', 'string', 'max:20'],
            'slides.*.chart.source' => ['nullable', 'string', 'max:200'],
            'slides.*.chart.labels' => ['nullable', 'array', 'max:'.Chart::MAX_LABELS],
            'slides.*.chart.labels.*' => ['nullable', 'string', 'max:40'],
            'slides.*.chart.series' => ['nullable', 'array', 'max:'.Chart::MAX_SERIES],
            'slides.*.chart.series.*' => ['array'],
            'slides.*.chart.series.*.name' => ['nullable', 'string', 'max:40'],
            'slides.*.chart.series.*.values' => ['nullable', 'array', 'max:'.Chart::MAX_LABELS],
            'slides.*.chart.series.*.values.*' => ['nullable', 'max:30'],

            // Список источников. Только http(s): ссылка станет кликабельной
            // в PDF и в просмотре, и javascript: туда попасть не должен
            'slides.*.sources' => ['nullable', 'array', 'max:12'],
            'slides.*.sources.*' => ['array'],
            'slides.*.sources.*.title' => ['nullable', 'string', 'max:200'],
            'slides.*.sources.*.url' => ['nullable', 'string', 'max:500', 'url:http,https'],

            // Картинка слайда. Из редактора она возвращается как была;
            // путь к файлу DeckRenderer ещё раз сверяет с папкой этой
            // презентации, здесь только ограничиваем форму и размер
            'slides.*.image' => ['nullable', 'array'],
            'slides.*.image.path' => ['nullable', 'string', 'max:200'],
            'slides.*.image.side' => ['nullable', 'string', 'in:left,right,cover,background'],
            'slides.*.image.scene' => ['nullable', 'string', 'max:2000'],
            'slides.*.image.format' => ['nullable', 'string', 'in:square,portrait'],
            // Картинку загрузил сам человек — без подписи «создана нейросетью»
            'slides.*.image.own' => ['nullable', 'boolean'],
            // Оформление текстов: у полей слайда, у пунктов, показателей, цитаты
            ...self::styleRules('slides.*.style'),
            ...self::styleRules('slides.*.bullets.*.style'),
            ...self::styleRules('slides.*.stats.*.style'),
            ...self::styleRules('slides.*.quote.style'),

            // Свой цвет фона слайда
            'slides.*.background' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'У презентации должно быть название.',
            'slides.required' => 'Должен остаться хотя бы один слайд.',
            'slides.min' => 'Должен остаться хотя бы один слайд.',
            'slides.max' => 'Больше тридцати слайдов не поместится.',
            'slides.*.heading.required' => 'У каждого слайда должен быть заголовок.',
            'slides.*.heading.max' => 'Заголовок длиннее 120 знаков не поместится на слайд.',
            'slides.*.sources.*.url.url' => 'Ссылка на источник должна начинаться с http:// или https://.',
        ];
    }
}
