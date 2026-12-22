<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    {{-- Мета-теги PWA: theme-color, ссылка на манифест, apple-touch-icon и т.д. --}}
    @pwaMeta

    @inertiaHead

    {{-- Точка входа Vite указывает на TS-файл demo-фронта. --}}
    @vite(['workbench/resources/css/app.css', 'workbench/resources/js/app.ts'])
</head>
<body>
@inertia

{{-- Регистрация service worker (инжектится пакетом). --}}
@pwaRegisterSW
</body>
</html>
