import { VitePWA } from 'vite-plugin-pwa';

// resources/js/plugin.ts
var DEFAULT_BUILD_BASE = "/build/";
var LARAVEL_DEFAULTS = {
  registerType: "autoUpdate",
  manifestFilename: "manifest.webmanifest",
  // Регистрацию SW берёт на себя blade-директива @pwaRegisterSW
  injectRegister: null,
  workbox: {
    cleanupOutdatedCaches: true,
    clientsClaim: true,
    skipWaiting: false,
    // Встраиваем рантайм Workbox прямо в sw.js: иначе он подключается
    // относительным importScripts('./workbox-*.js'), что ломается, когда
    // sw.js отдаётся не из build-каталога, а с корня (/sw.js).
    inlineWorkboxRuntime: true
  },
  devOptions: {
    enabled: false
  }
};
var DEFAULT_INERTIA_EXCLUDES = [
  /^\/api\//,
  /^\/sanctum\//,
  /^\/broadcasting\//,
  /^\/livewire\//,
  /^\/horizon\//,
  /^\/telescope\//,
  /^\/pulse\//
];
function laravelPwa(options = {}) {
  const {
    inertia = false,
    excludeFromSW = [],
    navigateFallback,
    base,
    ...vitePwaOptions
  } = options;
  const buildBase = (base ?? DEFAULT_BUILD_BASE).replace(/\/?$/, "/");
  const denylist = [
    ...inertia ? DEFAULT_INERTIA_EXCLUDES : [],
    ...excludeFromSW.map((p) => p instanceof RegExp ? p : new RegExp(p)),
    ...vitePwaOptions.workbox?.navigateFallbackDenylist ?? []
  ];
  const resolvedFallback = navigateFallback !== void 0 ? navigateFallback : inertia ? "/" : vitePwaOptions.workbox?.navigateFallback ?? null;
  const userEntries = vitePwaOptions.workbox?.additionalManifestEntries ?? [];
  const fallbackPrecached = userEntries.some(
    (entry) => (typeof entry === "string" ? entry : entry.url) === resolvedFallback
  );
  const additionalManifestEntries = resolvedFallback !== null && !fallbackPrecached ? [...userEntries, { url: resolvedFallback, revision: Date.now().toString(36) }] : userEntries;
  const merged = {
    ...LARAVEL_DEFAULTS,
    ...vitePwaOptions,
    workbox: {
      ...LARAVEL_DEFAULTS.workbox,
      // Делаем precache-URL абсолютными (`assets/x` → `/build/assets/x`),
      // чтобы SW корректно резолвил ассеты, будучи отданным с корня /sw.js.
      // Пользователь может переопределить через workbox.modifyURLPrefix.
      modifyURLPrefix: { "": buildBase },
      ...vitePwaOptions.workbox,
      ...resolvedFallback !== null ? { navigateFallback: resolvedFallback } : {},
      ...additionalManifestEntries.length > 0 ? { additionalManifestEntries } : {},
      ...denylist.length > 0 ? { navigateFallbackDenylist: denylist } : {}
    }
  };
  return VitePWA(merged);
}

// resources/js/register.ts
async function setupPwa(options = {}) {
  const { registerSW } = await import('virtual:pwa-register');
  const swOptions = {
    immediate: options.immediate ?? true,
    onRegisteredSW(_url, registration) {
      options.onRegistered?.(registration);
    }
  };
  if (options.onNeedRefresh) {
    swOptions.onNeedRefresh = options.onNeedRefresh;
  }
  if (options.onOfflineReady) {
    swOptions.onOfflineReady = options.onOfflineReady;
  }
  if (options.onRegisterError) {
    swOptions.onRegisterError = options.onRegisterError;
  }
  const updateSW = registerSW(swOptions);
  return { updateSW };
}

export { laravelPwa, setupPwa as registerSW, setupPwa };
//# sourceMappingURL=index.js.map
//# sourceMappingURL=index.js.map