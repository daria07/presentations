import inertia from '@inertiajs/vite';
import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import { defineConfig, lazyPlugins } from 'vite-plus';

export default defineConfig({
    plugins: lazyPlugins(() => [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.ts'],
            refresh: true,
            fonts: [
                bunny('Golos Text', {
                    weights: [400, 500, 600, 700],
                    subsets: ['latin', 'cyrillic'],
                }),
                bunny('Manrope', {
                    // 400 обязателен: текст пунктов в шаблоне набран
                    // обычным весом, а без файла браузер подставлял 500 —
                    // и в просмотре, и в PDF текст выходил жирнее
                    // задуманного и занимал больше места
                    weights: [400, 500, 700, 800],
                    subsets: ['latin', 'cyrillic'],
                }),
                bunny('Lora', {
                    weights: [500, 600, 700],
                    subsets: ['latin', 'cyrillic'],
                }),
                // Шрифты шаблонов презентаций: пара на каждую тему
                bunny('IBM Plex Sans', {
                    weights: [400, 500, 600, 700],
                    subsets: ['latin', 'cyrillic'],
                }),
                bunny('Unbounded', {
                    weights: [600, 800],
                    subsets: ['latin', 'cyrillic'],
                }),
                bunny('Nunito', {
                    weights: [400, 600, 800],
                    subsets: ['latin', 'cyrillic'],
                }),
                // «Журнальная»: заголовки шаблона «Премиум»
                bunny('Cormorant Garamond', {
                    weights: [500, 600, 700],
                    subsets: ['latin', 'cyrillic'],
                }),
                bunny('Onest', {
                    // 700 и 800 — интерфейс: заголовки страниц и логотип
                    weights: [400, 500, 600, 700, 800],
                    subsets: ['latin', 'cyrillic'],
                }),
            ],
        }),
        inertia(),
        tailwindcss(),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
        wayfinder({
            formVariants: true,
        }),
    ]),
    server: {
        watch: {
            ignored: [
                '**/.agents/**',
                '**/.claude/**',
                '**/.cursor/**',
                '**/.junie/**',
                '**/vendor/**',
            ],
        },
    },
    lint: {
        ignorePatterns: [
            'vendor/**',
            'node_modules/**',
            'public/**',
            'bootstrap/ssr/**',
            'tailwind.config.js',
            'resources/js/actions/**',
            'resources/js/components/ui/*',
            'resources/js/routes/**',
            'resources/js/wayfinder/**',
        ],
        options: {
            denyWarnings: true,
            typeAware: true,
        },
    },
    fmt: {
        printWidth: 80,
        tabWidth: 4,
        singleQuote: true,
        semi: true,
        singleAttributePerLine: false,
        htmlWhitespaceSensitivity: 'css',
        ignorePatterns: [
            '.github/**',
            'composer.json',
            'resources/js/components/ui/*',
            'resources/views/mail/*',
        ],
        sortTailwindcss: {
            functions: ['clsx', 'cn', 'cva'],
            entryPoint: 'resources/css/app.css',
        },
    },
});
