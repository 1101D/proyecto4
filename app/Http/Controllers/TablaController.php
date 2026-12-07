<?php

namespace App\Http\Controllers;

use App\Exceptions\ArchivoInvalido;
use App\Exports\TablaExport;
use App\Exports\TablaWord;
use App\Http\Requests\ImportarArchivoRequest;
use App\Support\AlmacenDeTablas;
use App\Support\LectorDeTablas;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Maatwebsite\Excel\Excel as ExcelFormato;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

class TablaController extends Controller
{
    /**
     * Formatos de descarga => nombre visible.
     *
     * @var array<string, string>
     */
    public const array FORMATOS = [
        'docx' => 'Word',
        'xlsx' => 'Excel',
        'pdf' => 'PDF',
        'csv' => 'CSV',
        'json' => 'JSON',
    ];

    public function __construct(
        private readonly AlmacenDeTablas $almacen,
        private readonly LectorDeTablas $lector,
    ) {}

    public function inicio(): View
    {
        return view('inicio', [
            'tablaAbierta' => $this->almacen->actual(),
            'extensiones' => LectorDeTablas::extensionesAceptadas(),
        ]);
    }

    public function importar(ImportarArchivoRequest $request): RedirectResponse
    {
        $archivo = $request->file('archivo');

        return $this->abrir(
            $archivo->getRealPath(),
            $archivo->getClientOriginalExtension(),
            pathinfo($archivo->getClientOriginalName(), PATHINFO_FILENAME),
        );
    }

    public function ejemplo(): RedirectResponse
    {
        return $this->abrir(resource_path('ejemplos/ventas.csv'), 'csv', 'Ventas de ejemplo');
    }

    public function datos(): View|RedirectResponse
    {
        $tabla = $this->almacen->actual();

        if ($tabla === null) {
            return redirect()->route('inicio');
        }

        return view('datos', ['tabla' => $tabla, 'formatos' => self::FORMATOS]);
    }

    public function exportar(string $formato): Response|RedirectResponse
    {
        $tabla = $this->almacen->actual();

        if ($tabla === null) {
            return redirect()->route('inicio');
        }

        $nombreArchivo = (Str::slug($tabla->nombre) ?: 'datos').'.'.$formato;

        return match ($formato) {
            'docx' => response()->download((new TablaWord($tabla))->guardarTemporal(), $nombreArchivo)->deleteFileAfterSend(),
            'xlsx' => Excel::download(new TablaExport($tabla), $nombreArchivo, ExcelFormato::XLSX),
            'csv' => Excel::download(new TablaExport($tabla), $nombreArchivo, ExcelFormato::CSV, ['Content-Type' => 'text/csv; charset=UTF-8']),
            'json' => response()->streamDownload(
                fn () => print (json_encode($tabla->comoRegistros(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)),
                $nombreArchivo,
                ['Content-Type' => 'application/json; charset=UTF-8'],
            ),
            'pdf' => Pdf::loadView('pdf.tabla', ['tabla' => $tabla])->setPaper('a4')->setOption('isFontSubsettingEnabled', true)->download($nombreArchivo),
        };
    }

    public function cerrar(): RedirectResponse
    {
        $this->almacen->olvidar();

        return redirect()->route('inicio');
    }

    private function abrir(string $ruta, string $extension, string $nombre): RedirectResponse
    {
        try {
            $tabla = $this->lector->leer($ruta, $extension, $nombre);
        } catch (ArchivoInvalido $error) {
            return redirect()->route('inicio')->withErrors(['archivo' => $error->getMessage()]);
        }

        $this->almacen->guardar($tabla);

        return redirect()->route('datos');
    }
}
