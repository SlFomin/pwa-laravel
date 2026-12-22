import { ref, onMounted, onUnmounted, type Ref } from 'vue';

/**
 * Демо-обёртка над событием `beforeinstallprompt`.
 *
 * Сам пакет @slfomin/pwa-laravel НЕ предоставляет install-логику в usePwa()
 * (там только manifestUrl / swInfo / navigateFallback / isOffline).
 * Логика установки живёт в blade-директиве @pwaInstallButton.
 * Здесь мы повторяем её во Vue, чтобы показать «кастомную» кнопку в SPA.
 */
export interface UseInstallPromptReturn {
    canInstall: Ref<boolean>;
    installed: Ref<boolean>;
    promptInstall: () => Promise<'accepted' | 'dismissed' | 'unavailable'>;
}

// Минимальный тип события (в lib.dom оно нестабильно типизировано).
interface BeforeInstallPromptEvent extends Event {
    prompt: () => Promise<void>;
    userChoice: Promise<{ outcome: 'accepted' | 'dismissed' }>;
}

export function useInstallPrompt(): UseInstallPromptReturn {
    const canInstall = ref(false);
    const installed = ref(false);
    let deferred: BeforeInstallPromptEvent | null = null;

    const onBeforeInstallPrompt = (e: Event) => {
        e.preventDefault();
        deferred = e as BeforeInstallPromptEvent;
        canInstall.value = true;
    };

    const onAppInstalled = () => {
        installed.value = true;
        canInstall.value = false;
        deferred = null;
    };

    onMounted(() => {
        window.addEventListener('beforeinstallprompt', onBeforeInstallPrompt);
        window.addEventListener('appinstalled', onAppInstalled);
    });

    onUnmounted(() => {
        window.removeEventListener('beforeinstallprompt', onBeforeInstallPrompt);
        window.removeEventListener('appinstalled', onAppInstalled);
    });

    const promptInstall = async (): Promise<'accepted' | 'dismissed' | 'unavailable'> => {
        if (!deferred) return 'unavailable';
        await deferred.prompt();
        const { outcome } = await deferred.userChoice;
        deferred = null;
        canInstall.value = false;
        return outcome;
    };

    return {
        canInstall,
        installed,
        promptInstall,
    };
}
