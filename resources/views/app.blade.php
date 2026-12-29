<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <link rel="preconnect" href="https://fonts.bunny.net" crossorigin>
        <link
            href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700|source-serif-4:600,700|jetbrains-mono:400,500,600&display=swap"
            rel="stylesheet"
        >

        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx'])
        <x-inertia::head>
            <title>{{ config('app.name', 'Karsa Belajar') }}</title>
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased bg-[#FAF8F5] text-slate-900 selection:bg-[#14533D]/15 selection:text-[#14533D]">
        <x-inertia::app />
    </body>
</html>
