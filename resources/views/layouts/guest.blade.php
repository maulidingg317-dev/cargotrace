<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sign in') · CargoTrace</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            50: '#f0fdfa', 100: '#ccfbf1', 200: '#99f6e4', 300: '#5eead4',
                            400: '#2dd4bf', 500: '#14b8a6', 600: '#0d9488', 700: '#0f766e',
                            800: '#115e59', 900: '#134e4a',
                        },
                    },
                },
            },
        };
    </script>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="h-full">
<div class="grid min-h-full lg:grid-cols-2">
    <div class="relative hidden flex-col justify-between overflow-hidden bg-slate-950 p-10 text-white lg:flex">
        <div class="absolute inset-0 bg-[radial-gradient(circle_at_20%_20%,rgba(13,148,136,0.35),transparent_45%),radial-gradient(circle_at_80%_90%,rgba(45,212,191,0.18),transparent_40%)]"></div>
        <div class="relative">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-600 text-sm font-bold">CT</span>
                <div>
                    <p class="text-base font-semibold">CargoTrace</p>
                    <p class="text-xs text-slate-400">Shipment visibility platform</p>
                </div>
            </div>

            <div class="mt-16 max-w-md">
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-brand-300">Web Programming 2 · UAS</p>
                <h1 class="mt-3 text-4xl font-semibold leading-tight">Every shipment, every stop, one trace.</h1>
                <p class="mt-4 text-sm leading-relaxed text-slate-300">
                    Track shipments from Southeast Asia to Australia, record every checkpoint,
                    detect delays with deterministic rules and manage exceptions before they escalate.
                </p>

                <ul class="mt-8 space-y-3 text-sm text-slate-300">
                    <li class="flex gap-3"><span class="mt-1 h-1.5 w-1.5 flex-none rounded-full bg-brand-400"></span> Shipment lifecycle with validated status transitions</li>
                    <li class="flex gap-3"><span class="mt-1 h-1.5 w-1.5 flex-none rounded-full bg-brand-400"></span> Tracking timeline and Leaflet map with OpenStreetMap</li>
                    <li class="flex gap-3"><span class="mt-1 h-1.5 w-1.5 flex-none rounded-full bg-brand-400"></span> ETA/delay rules (Group {{ config('cargotrace.group') }} threshold {{ config('cargotrace.delay.threshold_hours') }}h) and exception workflow</li>
                    <li class="flex gap-3"><span class="mt-1 h-1.5 w-1.5 flex-none rounded-full bg-brand-400"></span> Role-based access for administrators, operators and customers</li>
                </ul>
            </div>
        </div>

        <div class="relative flex flex-wrap gap-2 text-[11px] text-slate-400">
            <span class="rounded-full border border-white/10 px-3 py-1">Laravel</span>
            <span class="rounded-full border border-white/10 px-3 py-1">MySQL</span>
            <span class="rounded-full border border-white/10 px-3 py-1">REST API</span>
            <span class="rounded-full border border-white/10 px-3 py-1">Leaflet</span>
            <span class="rounded-full border border-white/10 px-3 py-1">OpenStreetMap</span>
            <span class="rounded-full border border-white/10 px-3 py-1">Open-Meteo</span>
        </div>
    </div>

    <div class="flex items-center justify-center px-5 py-10 sm:px-8">
        <div class="w-full max-w-md">
            <div class="mb-8 flex items-center gap-3 lg:hidden">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-700 text-sm font-bold text-white">CT</span>
                <div>
                    <p class="text-base font-semibold text-slate-900">CargoTrace</p>
                    <p class="text-xs text-slate-500">Shipment visibility platform</p>
                </div>
            </div>

            @include('partials.flash')
            @yield('content')
        </div>
    </div>
</div>
</body>
</html>