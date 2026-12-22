import type { Plugin } from 'vite';
import { VitePWA, type VitePWAOptions } from 'vite-plugin-pwa';
import type { LaravelPwaOptions } from './types';

// Дефолтный публичный префикс ассетов laravel-vite-plugin (buildDirectory).
const DEFAULT_BUILD_BASE = '/build/';

const LARAVEL_DEFAULTS: Partial<VitePWAOptions> = {
    registerType: 'autoUpdate',
    manifestFilename: 'manifest.webmanifest',
    // Регистрацию SW берёт на себя blade-директива @pwaRegisterSW
    injectRegister: null,
    workbox: {
        cleanupOutdatedCaches: true,
        clientsClaim: true,
        skipWaiting: false,
        // Встраиваем рантайм Workbox прямо в sw.js: иначе он подключается
        // относительным importScripts('./workbox-*.js'), что ломается, когда
        // sw.js отдаётся не из build-каталога, а с корня (/sw.js).
        inlineWorkboxRuntime: true,
    },
    devOptions: {
        enabled: false,
    },
};

const DEFAULT_INERTIA_EXCLUDES: RegExp[] = [
    /^\/api\//,
    /^\/sanctum\//,
    /^\/broadcasting\//,
    /^\/livewire\//,
    /^\/horizon\//,
    /^\/telescope\//,
    /^\/pulse\//,
];

export function laravelPwa(options: LaravelPwaOptions = {}): Plugin | Plugin[] {
    const {
        inertia = false,
        excludeFromSW = [],
        navigateFallback,
        base,
        ...vitePwaOptions
    } = options;

    // Префикс build-каталога с гарантированным завершающим слешем
    // ('/build' → '/build/'), чтобы precache-URL стали абсолютными.
    const buildBase = (base ?? DEFAULT_BUILD_BASE).replace(/\/?$/, '/');

    const denylist: RegExp[] = [
        ...(inertia ? DEFAULT_INERTIA_EXCLUDES : []),
        ...excludeFromSW.map((p) => (p instanceof RegExp ? p : new RegExp(p))),
        ...(vitePwaOptions.workbox?.navigateFallbackDenylist ?? []),
    ];

    const resolvedFallback =
        navigateFallback !== undefined
            ? navigateFallback
            : inertia
              ? '/'
              : (vitePwaOptions.workbox?.navigateFallback ?? null);

    // Fallback-страницу навигации отдаёт Laravel, в сборку Vite она не попадает.
    // Workbox же требует, чтобы она была в precache: иначе воркер падает при
    // запуске с ошибкой non-precached-url. Добавляем её в precache с ревизией
    // на каждую сборку, чтобы после деплоя воркер забирал свежую страницу.
    const userEntries = vitePwaOptions.workbox?.additionalManifestEntries ?? [];
    const fallbackPrecached = userEntries.some(
        (entry) => (typeof entry === 'string' ? entry : entry.url) === resolvedFallback,
    );
    const additionalManifestEntries =
        resolvedFallback !== null && !fallbackPrecached
            ? [...userEntries, { url: resolvedFallback, revision: Date.now().toString(36) }]
            : userEntries;

    const merged: Partial<VitePWAOptions> = {
        ...LARAVEL_DEFAULTS,
        ...vitePwaOptions,
        workbox: {
            ...LARAVEL_DEFAULTS.workbox,
            // Делаем precache-URL абсолютными (`assets/x` → `/build/assets/x`),
            // чтобы SW корректно резолвил ассеты, будучи отданным с корня /sw.js.
            // Пользователь может переопределить через workbox.modifyURLPrefix.
            modifyURLPrefix: { '': buildBase },
            ...vitePwaOptions.workbox,
            ...(resolvedFallback !== null ? { navigateFallback: resolvedFallback } : {}),
            ...(additionalManifestEntries.length > 0 ? { additionalManifestEntries } : {}),
            ...(denylist.length > 0 ? { navigateFallbackDenylist: denylist } : {}),
        },
    };

    return VitePWA(merged);
}