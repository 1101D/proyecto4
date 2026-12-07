@props(['titulo' => null])
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $titulo ? $titulo.' · ' : '' }}{{ config('app.name') }}</title>
    <meta name="description" content="Importa una tabla desde Excel, CSV o JSON y descárgala en Word, Excel, PDF, CSV o JSON.">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-800 antialiased">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-5xl items-center justify-between px-6 py-4">
            <a href="{{ route('inicio') }}" class="flex items-center gap-2.5 font-semibold text-slate-900">
                <span class="grid size-8 place-items-center rounded-lg bg-teal-600 text-white">
                    <svg class="size-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 4h7l5 5v11H7z"/><path d="M14 4v5h5"/><path d="M3 12h9m-3-3 3 3-3 3"/></svg>
                </span>
                {{ config('app.name') }}
            </a>
            <span class="text-sm text-slate-500">Proyecto de demostración · Laravel</span>
        </div>
    </header>

    <main class="mx-auto max-w-5xl px-6 py-10 sm:py-14">
        {{ $slot }}
    </main>

    <footer class="mx-auto max-w-5xl px-6 pb-10 text-sm text-slate-500">
        Los archivos se usan solo para la conversión y se borran a la hora. Hecho con Laravel, Laravel Excel, PhpWord y DomPDF.
    </footer>
</body>
</html>
