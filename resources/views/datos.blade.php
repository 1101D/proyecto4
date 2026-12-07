<x-layout :titulo="$tabla->nombre">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="text-sm font-medium uppercase tracking-wide text-teal-700">Importado desde {{ strtoupper($tabla->formatoOrigen) }}</p>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">{{ $tabla->nombre }}</h1>
            <p class="mt-1 text-slate-600">
                {{ number_format($tabla->totalFilas(), 0, ',', '.') }} {{ $tabla->totalFilas() === 1 ? 'fila' : 'filas' }}
                · {{ count($tabla->encabezados) }} {{ count($tabla->encabezados) === 1 ? 'columna' : 'columnas' }}
            </p>
        </div>
        <form method="POST" action="{{ route('cerrar') }}">
            @csrf
            <button type="submit" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100">
                Importar otro archivo
            </button>
        </form>
    </div>

    @if ($tabla->columnasOmitidas > 0)
        <p class="mt-6 rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-800">
            El archivo tenía {{ count($tabla->encabezados) + $tabla->columnasOmitidas }} columnas. Esta demo usa las primeras {{ count($tabla->encabezados) }}.
        </p>
    @endif

    <section class="mt-8 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="font-semibold text-slate-900">Descargar como</h2>
        <div class="mt-4 flex flex-wrap gap-3">
            @foreach ($formatos as $extension => $formato)
                <a
                    href="{{ route('exportar', $extension) }}"
                    class="inline-flex items-center gap-2 rounded-lg px-4 py-2.5 text-sm font-medium transition {{ $loop->first ? 'bg-teal-600 text-white hover:bg-teal-700' : 'border border-slate-300 text-slate-700 hover:bg-slate-100' }}"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4v12m0 0-4-4m4 4 4-4"/><path d="M4 20h16"/></svg>
                    {{ $formato }}
                    <span class="{{ $loop->first ? 'text-teal-100' : 'text-slate-400' }}">.{{ $extension }}</span>
                </a>
            @endforeach
        </div>
    </section>

    <section class="mt-8 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="max-h-[32rem] overflow-auto">
            <table class="w-full text-left text-sm">
                <thead class="sticky top-0 bg-slate-100 text-slate-700">
                    <tr>
                        @foreach ($tabla->encabezados as $indice => $encabezado)
                            <th scope="col" @class(['px-4 py-3 font-semibold whitespace-nowrap', 'text-right' => is_int($tabla->filas[0][$indice]) || is_float($tabla->filas[0][$indice])])>{{ $encabezado }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($tabla->filas as $fila)
                        <tr class="hover:bg-slate-50">
                            @foreach ($fila as $valor)
                                <td @class(['px-4 py-2.5', 'text-right tabular-nums' => is_int($valor) || is_float($valor)])>
                                    {{ is_bool($valor) ? ($valor ? 'Sí' : 'No') : $valor }}
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</x-layout>
