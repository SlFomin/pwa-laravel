<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { usePwa } from '@slfomin/pwa-laravel/vue';

const { isOffline } = usePwa();
</script>

<template>
    <Head title="Offline" />
    <main class="page">
        <h1>Офлайн-страница</h1>
        <p>
            Эту страницу можно использовать как <code>navigate_fallback</code>.
            Сейчас вы {{ isOffline ? 'офлайн' : 'онлайн' }}.
        </p>
        <a href="/">← На главную</a>
    </main>
</template>

<style scoped>
.page { max-width: 760px; margin: 0 auto; padding: 2rem 1.25rem; font-family: system-ui, sans-serif; }
a { color: #4f46e5; }
</style>
