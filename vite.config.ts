import { defineConfig } from 'vite';
import { resolve } from 'node:path';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';
import inertia from '@inertiajs/vite';

// Исходники JS-компаньона (@slfomin/pwa-laravel).
// Импортируем laravelPwa напрямую из TS-исходника, а не из dist/ —
// чтобы при правке плагина/composable работал HMR без пересборки tsup.
import { laravelPwa } from './resources/js';

// Куда Testbench складывает public-директорию.
const TESTBENCH_PUBLIC = 'vendor/orchestra/testbench-core/laravel/public';

export default defineConfig({
    // Этот конфиг лежит в КОРНЕ пакета, а ресурсы demo — в workbench/.
    // root оставляем в корне, все пути указываем относительно него.
    plugins: [
        laravel({
            input: [
                'workbench/resources/css/app.css',
                'workbench/resources/js/app.ts',
            ],
            refresh: [
                'workbench/resources/views/**',
                'workbench/routes/**',
            ],
            // hot-файл и build/manifest.json должны попасть туда,
            // где их ищет public_path() скелета Testbench.
            publicDirectory: TESTBENCH_PUBLIC,
            buildDirectory: 'build',
        }),

        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),

        inertia({
            ssr: false,
        }),

        // ВАЖНО: devOptions.enabled НЕ включаем —
        // при активном inertia() dev-SW падает с 404 (vite-plugin-pwa#628).
        // Реальный SW проверяется через `npm run build` + перезагрузку.
        laravelPwa({
            inertia: true,
            // Манифест в demo отдаёт сервер (динамический /manifest.webmanifest),
            // поэтому генерацию манифеста плагином отключаем.
            manifest: false,
            // strategies/registerType берутся из LARAVEL_DEFAULTS внутри плагина.
        }),
    ],

    resolve: {
        alias: {
            // Алиасы на ИСХОДНИКИ компаньона — живой HMR.
            // Импорты вида `@slfomin/pwa-laravel/vue` в demo резолвятся сюда.
            '@slfomin/pwa-laravel/vue': resolve(__dirname, 'resources/js/inertia/vue.ts'),
            '@slfomin/pwa-laravel/react': resolve(__dirname, 'resources/js/inertia/react.ts'),
            '@slfomin/pwa-laravel/svelte': resolve(__dirname, 'resources/js/inertia/svelte.ts'),
            '@slfomin/pwa-laravel': resolve(__dirname, 'resources/js/index.ts'),

            // Алиас для страниц demo, чтобы import.meta.glob и Inertia резолвили @/...
            '@': resolve(__dirname, 'workbench/resources/js'),
        },
    },

    server: {
        host: '0.0.0.0',
        port: 5173,
        strictPort: true,
        // DDEV пробрасывает 5173 наружу; origin нужен, чтобы браузер
        // тянул HMR-ассеты по правильному URL, а не по http://0.0.0.0:5173.
        origin: process.env.DDEV_PRIMARY_URL
            ? `${process.env.DDEV_PRIMARY_URL}:5173`
            : undefined,
        cors: {
            origin: /https?:\/\/([A-Za-z0-9\-.]+)?(\.ddev\.site)(?::\d+)?$/,
        },
        // HMR через тот же ddev.site-домен по 5173 (см. config.frontend.yaml).
        hmr: {
            clientPort: 5173,
        },
    },
});
