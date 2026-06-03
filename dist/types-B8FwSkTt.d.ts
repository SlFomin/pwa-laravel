import { VitePWAOptions } from 'vite-plugin-pwa';

interface LaravelPwaOptions extends Partial<VitePWAOptions> {
    /** Enable Inertia mode: sets navigateFallback='/' and excludes API routes */
    inertia?: boolean;
    /** Additional URL patterns to exclude from SW navigation handling */
    excludeFromSW?: (string | RegExp)[];
    /** Override navigate fallback URL. Pass null to disable. */
    navigateFallback?: string | null;
    /**
     * Public URL prefix where the built assets live — the laravel-vite-plugin
     * `buildDirectory` served path (default `/build/`). Used to rewrite the
     * service worker's precache URLs to absolute paths so the SW keeps working
     * when served from a different location than the build dir (the package
     * serves it from the root `/sw.js`). Override per build to support multiple
     * PWAs with different build directories.
     */
    base?: string;
}
interface PwaRegisterOptions {
    onNeedRefresh?: () => void;
    onOfflineReady?: () => void;
    onRegistered?: (reg?: ServiceWorkerRegistration) => void;
    onRegisterError?: (error: unknown) => void;
    immediate?: boolean;
}
interface PwaSharedProps {
    manifest_url: string;
    sw: {
        url: string;
        scope: string;
        register_type: 'autoUpdate' | 'prompt';
        auto_register: boolean;
        available: boolean;
    };
    navigate_fallback: string | null;
    is_ssr: boolean;
}

export type { LaravelPwaOptions as L, PwaRegisterOptions as P, PwaSharedProps as a };
