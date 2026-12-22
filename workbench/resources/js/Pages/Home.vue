<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { usePwa } from '@slfomin/pwa-laravel/vue';
import { useInstallPrompt } from '@/composables/useInstallPrompt';

// Реальный API пакета: manifestUrl, swInfo, navigateFallback, isOffline.
const { manifestUrl, swInfo, navigateFallback, isOffline } = usePwa();

// Install-логику добавляем отдельно (см. комментарий в composable).
const { canInstall, installed, promptInstall } = useInstallPrompt();
</script>

<template>
    <Head title="Демо" />

    <main class="page">
        <!-- Offline-баннер: реактивен через usePwa().isOffline -->
        <header v-if="isOffline" class="banner banner--offline">
            Вы офлайн — показано закэшированное содержимое.
        </header>

        <h1>PWA Laravel — демо Workbench</h1>
        <p class="lede">
            Эта страница работает на Inertia + Vue 3 и использует composable
            <code>usePwa()</code> из пакета.
        </p>

        <section class="card">
            <h2>Состояние PWA</h2>
            <dl class="kv">
                <dt>Manifest URL</dt>
                <dd>{{ manifestUrl ?? '—' }}</dd>

                <dt>Service Worker</dt>
                <dd>{{ swInfo?.url ?? '—' }}</dd>

                <dt>Register type</dt>
                <dd>{{ swInfo?.register_type ?? '—' }}</dd>

                <dt>SW доступен</dt>
                <dd>{{ swInfo?.available ? 'да' : 'нет' }}</dd>

                <dt>Navigate fallback</dt>
                <dd>{{ navigateFallback ?? '—' }}</dd>

                <dt>Сеть</dt>
                <dd>{{ isOffline ? 'офлайн' : 'онлайн' }}</dd>
            </dl>
        </section>

        <section class="card">
            <h2>Установка приложения</h2>
            <p v-if="installed">Приложение установлено ✓</p>
            <button
                v-else
                class="btn"
                :disabled="!canInstall"
                @click="promptInstall"
            >
                {{ canInstall ? 'Установить приложение' : 'Установка пока недоступна' }}
            </button>
            <p class="hint">
                Кнопка активируется, когда браузер бросит
                <code>beforeinstallprompt</code> (нужен production-SW: соберите
                через <code>npm run build</code> и перезагрузите).
            </p>
        </section>

        <section class="card">
            <h2>Inertia shared props (page.props.pwa)</h2>
            <p class="hint">
                Доказывает, что middleware <code>pwa.inertia</code> и автошаринг
                реально кладут данные в общие пропсы.
            </p>
            <pre class="dump">{{ JSON.stringify({ manifestUrl, swInfo, navigateFallback }, null, 2) }}</pre>
        </section>

        <nav class="links">
            <a href="/offline">Страница offline</a>
            <a href="/manifest.webmanifest" target="_blank">Манифест</a>
            <a href="/sw.js" target="_blank">Service Worker</a>
        </nav>
    </main>
</template>

<style scoped>
.page { max-width: 760px; margin: 0 auto; padding: 2rem 1.25rem; font-family: system-ui, sans-serif; }
.lede { color: #475569; }
.banner { padding: .75rem 1rem; border-radius: .5rem; margin-bottom: 1rem; font-weight: 600; }
.banner--offline { background: #fef3c7; color: #92400e; }
.card { border: 1px solid #e2e8f0; border-radius: .75rem; padding: 1.25rem; margin: 1rem 0; }
.card h2 { margin-top: 0; font-size: 1.05rem; }
.kv { display: grid; grid-template-columns: 180px 1fr; gap: .35rem 1rem; margin: 0; }
.kv dt { color: #64748b; }
.kv dd { margin: 0; font-family: ui-monospace, monospace; word-break: break-all; }
.btn { padding: .6rem 1.1rem; border: 0; border-radius: .5rem; background: #4f46e5; color: #fff; font-weight: 600; cursor: pointer; }
.btn:disabled { background: #cbd5e1; cursor: not-allowed; }
.hint { color: #94a3b8; font-size: .85rem; }
.dump { background: #0f172a; color: #e2e8f0; padding: 1rem; border-radius: .5rem; overflow: auto; font-size: .8rem; }
.links { display: flex; gap: 1rem; margin-top: 1.5rem; }
.links a { color: #4f46e5; }
</style>
