<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ?? config('app.name', 'Toko Mas Adil') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        @stack('styles')
    </head>
    <body class="font-sans text-gray-900 bg-[#f4f5f6] lg:bg-[#f8f9fa] antialiased min-h-screen">
        <!-- Adaptive Navigation (Bottom Bar on Mobile/Tablet, Left Sidebar on Desktop lg+) -->
        <x-bottom-nav :active="$active ?? null" />

        <div class="min-h-screen flex flex-col items-center lg:items-stretch lg:pl-64">
            <!-- Responsive App Shell: Mobile/Tablet framed container, full workspace on Desktop (lg+) -->
            <div class="w-full max-w-[500px] sm:max-w-xl md:max-w-3xl lg:max-w-none min-h-screen bg-[#f8f9fa] shadow-xl sm:my-4 sm:rounded-3xl border border-gray-100 lg:my-0 lg:rounded-none lg:shadow-none lg:border-0 flex flex-col relative overflow-x-clip">
                <!-- Global Flash Alerts -->
                <div class="lg:max-w-7xl lg:w-full lg:mx-auto lg:px-4">
                    <x-alert />
                </div>

                <!-- Page Content -->
                <main class="flex-1 pb-24 lg:pb-10">
                    {{ $slot }}
                </main>
            </div>
        </div>

        <div id="app-toast-root" class="fixed top-3 left-1/2 -translate-x-1/2 lg:left-[calc(50%+8rem)] z-[60] w-full max-w-[468px] px-4 pointer-events-none space-y-2" aria-live="polite"></div>

        <div id="receipt-print-root" class="hidden" aria-hidden="true"></div>

        @stack('scripts')
    </body>
</html>
