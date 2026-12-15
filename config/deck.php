<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Размер слайда
    |--------------------------------------------------------------------------
    | 16:9 в миллиметрах — те же пропорции, что у PowerPoint по умолчанию.
    */

    'width' => 338.667,
    'height' => 190.5,

    /*
    |--------------------------------------------------------------------------
    | Оформление: гамма и тема — две независимые оси
    |--------------------------------------------------------------------------
    | Гамма отвечает только за цвет: десять ролей, ничего больше.
    | Тема — за характер: шрифты, кегли, скругления, линии, тени, поля.
    | Любая гамма сочетается с любой темой, поэтому вариантов 24,
    | и каждый собран осознанно, а не случайной комбинацией.
    */

    'default_palette' => 'fog',
    'default_theme' => 'precise',

    'palettes' => [

        'fog' => [
            'name' => 'Туман',
            'note' => 'Собранный slate-blue: деловая нейтраль',
            'paper' => '#FCFCFD',
            'ink' => '#13161A',
            'muted' => '#5F6874',
            'rule' => '#D8DEE6',
            'accent' => '#4E6F97',
            'accent_ink' => '#35577E',
            'accent_soft' => '#E8EEF6',
            'cover_bg' => '#516277',
            'cover_ink' => '#FFFFFF',
            'cover_accent' => '#B6C6DA',
        ],

        'graphite' => [
            'name' => 'Графит',
            'note' => 'Тёмная обложка, холодный синий: деловая и строгая',
            'paper' => '#FBFBFC',
            'ink' => '#14161A',
            'muted' => '#5F6672',
            'rule' => '#E3E6EA',
            'accent' => '#4A6FA5',
            'accent_ink' => '#3A5A8A',
            'accent_soft' => '#E9EEF6',
            'cover_bg' => '#14161A',
            'cover_ink' => '#F7F8FA',
            'cover_accent' => '#8FA9D0',
        ],

        'clay' => [
            'name' => 'Глина',
            'note' => 'Уверенная терракота',
            'paper' => '#FFFDFC',
            'ink' => '#211713',
            'muted' => '#6E6158',
            'rule' => '#E5D9D0',
            'accent' => '#B96A43',
            'accent_ink' => '#8E4E2E',
            'accent_soft' => '#F7E5DC',
            'cover_bg' => '#8C4F31',
            'cover_ink' => '#FFF8F4',
            'cover_accent' => '#E0A07B',
        ],

        'sage' => [
            'name' => 'Шалфей',
            'note' => 'Глубокий академический зелёный',
            'paper' => '#FBFCFB',
            'ink' => '#111A15',
            'muted' => '#5D6962',
            'rule' => '#D9E1DC',
            'accent' => '#4F7C67',
            'accent_ink' => '#355B49',
            'accent_soft' => '#E3EEE8',
            'cover_bg' => '#3F5F4D',
            'cover_ink' => '#F7FBF8',
            'cover_accent' => '#96B7A5',
        ],

        'wine' => [
            'name' => 'Вино',
            'note' => 'Editorial: глубоко и серьёзно',
            'paper' => '#FFFCFD',
            'ink' => '#1D1216',
            'muted' => '#6B5D63',
            'rule' => '#E4D8DD',
            'accent' => '#8C3F57',
            'accent_ink' => '#6A293F',
            'accent_soft' => '#F2E3E8',
            'cover_bg' => '#4A2230',
            'cover_ink' => '#FFF8FA',
            'cover_accent' => '#D18AA0',
        ],

        'honey' => [
            'name' => 'Мёд',
            'note' => 'Янтарь: тепло и статус',
            'paper' => '#FFFDF9',
            'ink' => '#21180E',
            'muted' => '#716455',
            'rule' => '#E6DCCB',
            'accent' => '#B8882F',
            'accent_ink' => '#8B6417',
            'accent_soft' => '#F5E9D1',
            'cover_bg' => '#7A5616',
            'cover_ink' => '#FFF9F0',
            'cover_accent' => '#E2BE67',
        ],

        'lagoon' => [
            'name' => 'Лагуна',
            'note' => 'Технологичная: digital, AI, SaaS, аналитика',
            'paper' => '#FAFCFD',
            'ink' => '#0E1C24',
            'muted' => '#586D79',
            'rule' => '#D6E3E9',
            'accent' => '#2F7E99',
            'accent_ink' => '#1B6078',
            'accent_soft' => '#DFEEF4',
            'cover_bg' => '#17394A',
            'cover_ink' => '#F4FBFD',
            'cover_accent' => '#73B8CE',
        ],

        'iris' => [
            'name' => 'Ирис',
            'note' => 'Взрослый креативный фиолетовый',
            'paper' => '#FDFCFE',
            'ink' => '#18131E',
            'muted' => '#675F72',
            'rule' => '#E1DBE8',
            'accent' => '#6F58A8',
            'accent_ink' => '#533D85',
            'accent_soft' => '#ECE5F4',
            'cover_bg' => '#43355E',
            'cover_ink' => '#FBF8FE',
            'cover_accent' => '#AF9AD8',
        ],

        'neon' => [
            'name' => 'Неон',
            'note' => 'Яркая, но под контролем',
            'paper' => '#FFFDFD',
            'ink' => '#1B1020',
            'muted' => '#6E5C73',
            'rule' => '#EADDE7',
            'accent' => '#C93C7E',
            'accent_ink' => '#9A245D',
            'accent_soft' => '#FEE1EC',
            'cover_bg' => '#3B164B',
            'cover_ink' => '#FFF8FC',
            'cover_accent' => '#FF84B3',
        ],

        'night' => [
            'name' => 'Ночь',
            'note' => 'Тёмные слайды целиком — для зала и проектора',
            'paper' => '#14151A',
            'ink' => '#F2F3F6',
            'muted' => '#9BA1AC',
            'rule' => '#2A2D36',
            'accent' => '#7FA3DC',
            'accent_ink' => '#A9C0EA',
            'accent_soft' => '#1E212A',
            'cover_bg' => '#0B0C10',
            'cover_ink' => '#F7F8FA',
            'cover_accent' => '#A9C0EA',
        ],

        // Для шаблона «Премиум»: молочный фон, бордовый акцент, тёплое золото
        'champagne' => [
            'name' => 'Шампань',
            'note' => 'Молочный фон, бордовый акцент и тёплое золото',
            // Только для своего шаблона: в выборе гаммы её нет
            'template_only' => true,
            'paper' => '#F7F3EC',
            'ink' => '#28231F',
            'muted' => '#776D63',
            'rule' => '#DED5C9',
            'accent' => '#80505A',
            'accent_ink' => '#633943',
            'accent_soft' => '#EEE4DF',
            'cover_bg' => '#38252B',
            'cover_ink' => '#F8F2E9',
            'cover_accent' => '#C7AA82',
        ],

        // Для шаблона «Швейцарский»: белое поле, графит, сигнальный красный
        'swiss' => [
            'name' => 'Швейцарская',
            'note' => 'Белое поле, графитовая типографика и сигнальный красный',
            // Только для своего шаблона: в выборе гаммы её нет
            'template_only' => true,
            'paper' => '#FFFFFF',
            'ink' => '#111111',
            'muted' => '#626262',
            'rule' => '#D8D8D8',
            'accent' => '#E1262F',
            'accent_ink' => '#B51D25',
            'accent_soft' => '#FCE9E9',
            'cover_bg' => '#E1262F',
            'cover_ink' => '#FFFFFF',
            'cover_accent' => '#FFFFFF',
        ],

        // Палитры шаблонов «Брутализм», «Органический», «Неон», «Мемфис»
        'brutalist' => [
            'name' => 'Брутализм',
            'note' => 'Тёплый белый, чёрный и кислотно-жёлтый акцент',
            // Только для своего шаблона: в выборе гаммы её нет
            'template_only' => true,
            'paper' => '#F4F1E8',
            'ink' => '#111111',
            'muted' => '#55534E',
            'rule' => '#111111',
            'accent' => '#E8F044',
            'accent_ink' => '#111111',
            'accent_soft' => '#EEF2A7',
            'cover_bg' => '#E8F044',
            'cover_ink' => '#111111',
            'cover_accent' => '#111111',
        ],

        'organic' => [
            'name' => 'Органика',
            'note' => 'Песочный, оливковый и природные оттенки',
            // Только для своего шаблона: в выборе гаммы её нет
            'template_only' => true,
            'paper' => '#F3EBDD',
            'ink' => '#302D24',
            'muted' => '#77715F',
            'rule' => '#D8CCB7',
            'accent' => '#69734A',
            'accent_ink' => '#39412B',
            'accent_soft' => '#E5E3D0',
            'cover_bg' => '#D9C7A5',
            'cover_ink' => '#302D24',
            'cover_accent' => '#69734A',
        ],

        'memphis' => [
            'name' => 'Мемфис',
            'note' => 'Яркий розовый, жёлтый, голубой и чёрный',
            // Только для своего шаблона: в выборе гаммы её нет
            'template_only' => true,
            'paper' => '#FFFDF8',
            'ink' => '#17151B',
            'muted' => '#55515D',
            'rule' => '#17151B',
            'accent' => '#F018A8',
            'accent_ink' => '#17151B',
            'accent_soft' => '#FFF04A',
            'cover_bg' => '#F018A8',
            'cover_ink' => '#17151B',
            'cover_accent' => '#FFF04A',
        ],

        'cyber' => [
            'name' => 'Киберсиний',
            'note' => 'Тёмный синий фон и светящийся голубой',
            // Только для своего шаблона: в выборе гаммы её нет
            'template_only' => true,
            'paper' => '#0B1220',
            'ink' => '#E8F1FF',
            'muted' => '#8FA3BF',
            'rule' => '#1E2B40',
            'accent' => '#22D3EE',
            'accent_ink' => '#67E8F9',
            'accent_soft' => '#0F1E33',
            'cover_bg' => '#0F2747',
            'cover_ink' => '#F0F9FF',
            'cover_accent' => '#22D3EE',
        ],
    ],

    'themes' => [

        'precise' => [
            'name' => 'Строгая',
            'note' => 'Прямые углы, волосяные линии, деловой тон',
            'style' => 'precise',
            'font_display' => 'IBM Plex Sans',
            'font_body' => 'IBM Plex Sans',
            // Стиль картинок к теме: все картинки презентации в одном ключе
            // Первое предложение уходит и в короткий запрос (compactPrompt),
            // поэтому главное — «настоящая фотография» — стоит в нём.
            // gpt-image без прямого запрета охотно уходит в цифровую живопись
            'image_style' => 'Photorealistic real-world photograph shot on a full-frame camera with a 35mm lens. '
                .'Natural light, true-to-life textures and skin, realistic depth of field, '
                .'restrained muted colors, calm documentary feel. '
                .'Not an illustration, not a painting, not a 3D render, not digital art.',
        ],

        'bold' => [
            'name' => 'Модная',
            'note' => 'Крупный гротеск, скругления, мягкие тени',
            'style' => 'bold',
            'font_display' => 'Unbounded',
            'font_body' => 'Manrope',
            'image_style' => 'Bold contemporary digital illustration, vivid saturated colors, '
                .'clean confident shapes, subtle grain.',
        ],

        'soft' => [
            'name' => 'Мягкая',
            'note' => 'Округлый шрифт, воздух, спокойный ритм',
            'style' => 'soft',
            'font_display' => 'Nunito',
            'font_body' => 'Onest',
            'image_style' => 'Soft watercolor illustration, gentle pastel palette, '
                .'light paper texture, airy and calm.',
        ],

        // Журнальная типографика: антиква в заголовках, тонкие линии
        'luxury' => [
            'name' => 'Журнальная',
            'note' => 'Антиква в заголовках, тонкие линии, благородные оттенки',
            'style' => 'luxury',
            'font_display' => 'Cormorant Garamond',
            'font_body' => 'Manrope',
            'image_style' => 'Photorealistic luxury editorial photography, refined art direction, '
                .'natural cinematic light, warm muted colors, tactile materials, elegant composition. '
                .'Real-world photograph, not illustration, not 3D render, not digital art.',
        ],

        // Международный типографический стиль: сетка, крупный гротеск, контраст
        'swiss' => [
            'name' => 'Гротеск',
            'note' => 'Типографическая сетка, крупный гротеск, прямые формы',
            'style' => 'swiss',
            'font_display' => 'IBM Plex Sans',
            'font_body' => 'IBM Plex Sans',
            'image_style' => 'Swiss editorial art direction, precise geometric composition, '
                .'clean architecture, documentary photography, neutral grayscale palette '
                .'with restrained signal-red accents. Real-world photograph, not illustration, '
                .'not 3D render, not digital art.',
        ],

        // Стили только на CSS, без своих композиций
        'brutalist' => [
            'name' => 'Плакатная',
            'note' => 'Плакатная типографика, жёсткие формы и контраст',
            'style' => 'brutalist',
            'font_display' => 'Unbounded',
            'font_body' => 'Manrope',
            'image_style' => 'Raw contemporary editorial photography, direct flash, hard shadows, industrial materials, concrete, metal, strong graphic framing, high contrast, minimal color with occasional acid-yellow accents. Real-world photograph, not illustration, not 3D render, not digital art.',
        ],

        'organic' => [
            'name' => 'Органическая',
            'note' => 'Натуральные материалы и мягкая типографика',
            'style' => 'organic',
            'font_display' => 'Lora',
            'font_body' => 'Manrope',
            'image_style' => 'Warm natural editorial photography, olive branches, linen, stone, sunlight, tactile natural materials, muted earthy colors. Photorealistic, not illustration.',
        ],

        'neon' => [
            'name' => 'Неоновая',
            'note' => 'Тёмная технологичная эстетика и яркие световые акценты',
            'style' => 'neon',
            'font_display' => 'Manrope',
            'font_body' => 'Manrope',
            'image_style' => 'Futuristic technology editorial photography, dark navy environments, cyan and electric blue light, luminous interfaces, realistic cinematic photography, not illustration.',
        ],

        'memphis' => [
            'name' => 'Мемфис',
            'note' => 'Геометрия, яркие цвета и игривые формы',
            'style' => 'memphis',
            'font_display' => 'Unbounded',
            'font_body' => 'Manrope',
            'image_style' => 'Playful Memphis design art direction, bold geometric shapes, vivid pink yellow cyan and black, clean graphic composition, contemporary editorial photography, no text.',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Шаблоны: готовые сочетания
    |--------------------------------------------------------------------------
    | Шаблон — это тема и гамма плюс то, что иначе выбиралось бы случайно
    | (LayoutVariants): вид обложки, вид итога, какие раскладки пунктов
    | встречаются и какими маркерами. Каждый шаблон — со своей обложкой,
    | поэтому шесть видов обложки дают шесть узнаваемых шаблонов.
    |
    | cover: photo | split | bottom | center — с фото;
    |        plain | center-plain — без фото (обложку не рисуем вовсе).
    | bullets: раскладки пунктов, из которых выбираем (list — всегда запас).
    | marker: number — чаще номера; dot — чаще точки.
    */

    'default_template' => 'precise',

    'templates' => [

        // Три исходные темы — шаблонами, с их стилями. «Строгая» — по умолчанию
        'precise' => [
            'name' => 'Строгая',
            'note' => 'Прямые углы, волосяные линии, деловой тон',
            'theme' => 'precise',
            'palette' => 'fog',
            'cover' => 'photo',
            'closing' => 'dark',
            'bullets' => ['list', 'columns', 'numbered', 'cards', 'lead'],
            'marker' => 'number',
        ],

        'bold' => [
            'name' => 'Модная',
            'note' => 'Крупный гротеск, скругления, мягкие тени',
            'theme' => 'bold',
            'palette' => 'iris',
            'cover' => 'bottom',
            'closing' => 'dark',
            'bullets' => ['cards', 'lead', 'list', 'columns'],
            'marker' => 'number',
        ],

        'soft' => [
            'name' => 'Мягкая',
            'note' => 'Округлый шрифт, воздух, спокойный ритм',
            'theme' => 'soft',
            'palette' => 'sage',
            'cover' => 'center',
            'closing' => 'split',
            'bullets' => ['list', 'cards', 'numbered'],
            'marker' => 'dot',
        ],

        // Дизайн-системы
        'luxury' => [
            'name' => 'Премиум',
            'note' => 'Журнальная типографика, молочный фон и глубокий бордовый',
            'theme' => 'luxury',
            'palette' => 'champagne',
            // Раздел галереи: «Дизайнерские» (без поля — «Простые»)
            'group' => 'design',
            'cover' => 'plain',
            'closing' => 'dark',
            'bullets' => ['list', 'columns', 'lead'],
            'marker' => 'dot',
        ],

        'swiss' => [
            'name' => 'Швейцарский',
            'note' => 'Типографическая сетка, крупные заголовки и красные акценты',
            'theme' => 'swiss',
            'palette' => 'swiss',
            // Раздел галереи: «Дизайнерские» (без поля — «Простые»)
            'group' => 'design',
            'cover' => 'plain',
            'closing' => 'split',
            'bullets' => ['list', 'columns', 'numbered'],
            'marker' => 'number',
        ],

        'brutalist' => [
            'name' => 'Брутализм',
            'note' => 'Крупная типографика, чёрные блоки и кислотный акцент',
            'theme' => 'brutalist',
            'palette' => 'brutalist',
            // Раздел галереи: «Дизайнерские» (без поля — «Простые»)
            'group' => 'design',
            'cover' => 'plain',
            'closing' => 'dark',
            'bullets' => ['lead', 'numbered', 'columns'],
            'marker' => 'number',
        ],

        'organic' => [
            'name' => 'Органический',
            'note' => 'Тёплый, естественный и спокойный',
            'theme' => 'organic',
            'palette' => 'organic',
            // Раздел галереи: «Дизайнерские» (без поля — «Простые»)
            'group' => 'design',
            'cover' => 'plain',
            'closing' => 'split',
            'bullets' => ['cards', 'list', 'columns'],
            'marker' => 'dot',
        ],

        'neon' => [
            'name' => 'Неон',
            'note' => 'Технологичный, контрастный, цифровой',
            'theme' => 'neon',
            'palette' => 'cyber',
            // Раздел галереи: «Дизайнерские» (без поля — «Простые»)
            'group' => 'design',
            'cover' => 'plain',
            'closing' => 'dark',
            'bullets' => ['numbered', 'columns', 'lead'],
            'marker' => 'number',
        ],

        'memphis' => [
            'name' => 'Мемфис',
            'note' => 'Яркий, креативный, геометричный',
            'theme' => 'memphis',
            'palette' => 'memphis',
            // Раздел галереи: «Дизайнерские» (без поля — «Простые»)
            'group' => 'design',
            'cover' => 'plain',
            'closing' => 'split',
            'bullets' => ['cards', 'columns', 'numbered'],
            'marker' => 'dot',
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Где хранить готовые файлы
    |--------------------------------------------------------------------------
    */

    'disk' => env('DECK_DISK', 'local'),

    // Путь к бинарнику Chrome. Пусто — Browsershot ищет сам.
    'chrome_path' => env('CHROME_PATH'),

    'path' => 'presentations',

];
