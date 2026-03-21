<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300;400;500;600;700&display=swap" rel="stylesheet">

        @livewireStyles
    </head>
    <body class="bg-[#050505] text-white antialiased font-['Space_Grotesk']">
        <div class="parallax-bg"></div>

        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0">
            <div class="mb-12">
                <a href="/" wire:navigate class="flex items-center gap-2 group">
                    <div class="w-10 h-10 rounded-xl bg-[#FF003C] flex items-center justify-center font-black text-sm shadow-[0_0_20px_rgba(255,0,60,0.4)]">GS</div>
                    <span class="font-black text-2xl tracking-tighter uppercase text-white">GSM<span class="text-[#FF003C]">SERVER</span></span>
                </a>
            </div>

            <div class="w-full sm:max-w-md mt-6 px-10 py-12 glass shadow-2xl rounded-3xl border-white/10">
                {{ $slot }}
            </div>
        </div>

        @livewireScripts
    </body>
</html>
