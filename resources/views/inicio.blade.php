<x-layout>
    <section class="max-w-2xl">
        <h1 class="text-3xl font-semibold tracking-tight text-slate-900 sm:text-4xl">Convierte tus tablas a cualquier formato</h1>
        <p class="mt-3 text-lg text-slate-600">
            Sube un archivo Excel, CSV o JSON, revisa los datos y descárgalos como Word, Excel, PDF, CSV o JSON.
        </p>
    </section>

    @if ($tablaAbierta)
        <div class="mt-8 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-teal-200 bg-teal-50 px-5 py-4 text-sm">
            <span>Tienes abierto <strong class="font-semibold">{{ $tablaAbierta->nombre }}</strong>.</span>
            <a href="{{ route('datos') }}" class="font-medium text-teal-700 hover:text-teal-900">Volver a sus datos &rarr;</a>
        </div>
    @endif

    <div class="mt-8 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <form method="POST" action="{{ route('importar') }}" enctype="multipart/form-data" data-subir>
            @csrf
            <label
                for="archivo"
                class="flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-slate-300 px-6 py-12 text-center transition hover:border-teal-500 hover:bg-teal-50/40 data-arrastrando:border-teal-500 data-arrastrando:bg-teal-50"
                data-zona
            >
                <svg class="size-10 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 16V4m0 0-4 4m4-4 4 4"/><path d="M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"/></svg>
                <span class="mt-4 font-medium text-slate-900" data-nombre-archivo>Arrastra tu archivo aquí o haz clic para elegirlo</span>
                <span class="mt-1 text-sm text-slate-500">Excel (.xlsx, .xls), ODS, CSV o JSON · hasta 2 MB</span>
                <input
                    id="archivo"
                    name="archivo"
                    type="file"
                    class="sr-only"
                    accept="{{ collect($extensiones)->map(fn ($extension) => '.'.$extension)->implode(',') }}"
                    required
                >
            </label>

            @error('archivo')
                <p class="mt-3 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">{{ $message }}</p>
            @enderror

            <button type="submit" class="mt-5 w-full rounded-lg bg-teal-600 px-5 py-3 font-medium text-white transition hover:bg-teal-700 disabled:opacity-60 sm:w-auto">
                Importar archivo
            </button>
        </form>

        <form method="POST" action="{{ route('ejemplo') }}" class="mt-5 border-t border-slate-100 pt-5 text-sm text-slate-600">
            @csrf
            ¿No tienes un archivo a mano?
            <button type="submit" class="font-medium text-teal-700 underline-offset-4 hover:underline">Probar con un archivo de ejemplo</button>
        </form>
    </div>

    <section class="mt-12 grid gap-6 sm:grid-cols-3">
        @foreach ([
            ['1', 'Importa', 'Excel, ODS, CSV (con coma o punto y coma) o JSON.'],
            ['2', 'Revisa', 'Ves los datos en una tabla antes de descargar. Se usan hasta 4 columnas.'],
            ['3', 'Descarga', 'En Word, Excel, PDF, CSV o JSON, con un solo clic.'],
        ] as [$numero, $paso, $detalle])
            <div>
                <span class="grid size-8 place-items-center rounded-full bg-slate-900 text-sm font-semibold text-white">{{ $numero }}</span>
                <h2 class="mt-3 font-semibold text-slate-900">{{ $paso }}</h2>
                <p class="mt-1 text-sm text-slate-600">{{ $detalle }}</p>
            </div>
        @endforeach
    </section>
</x-layout>
