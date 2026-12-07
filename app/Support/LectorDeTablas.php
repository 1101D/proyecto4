<?php

namespace App\Support;

use App\Exceptions\ArchivoInvalido;
use App\Imports\HojaImport;
use Maatwebsite\Excel\Excel as ExcelFormato;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

/**
 * Convierte un archivo Excel, ODS, CSV o JSON en una Tabla.
 *
 * La primera fila con datos se usa como encabezados.
 */
class LectorDeTablas
{
    public const int MAXIMO_FILAS = 500;

    /**
     * Es una demo: cada documento usa como máximo 4 columnas.
     */
    public const int MAXIMO_COLUMNAS = 4;

    /**
     * Extensión del archivo => tipo de lector de Laravel Excel.
     *
     * @var array<string, string>
     */
    private const array LECTORES = [
        'xlsx' => ExcelFormato::XLSX,
        'xls' => ExcelFormato::XLS,
        'ods' => ExcelFormato::ODS,
        'csv' => ExcelFormato::CSV,
        'txt' => ExcelFormato::CSV,
    ];

    /**
     * @return list<string>
     */
    public static function extensionesAceptadas(): array
    {
        return [...array_keys(self::LECTORES), 'json'];
    }

    /**
     * @throws ArchivoInvalido
     */
    public function leer(string $ruta, string $extension, string $nombre): Tabla
    {
        $extension = strtolower($extension);

        if (! in_array($extension, self::extensionesAceptadas(), true)) {
            throw new ArchivoInvalido('Ese tipo de archivo no está soportado.');
        }

        $filas = $extension === 'json'
            ? $this->filasDesdeJson($ruta)
            : $this->filasDesdeHoja($ruta, self::LECTORES[$extension]);

        return $this->armarTabla($filas, $nombre, $extension);
    }

    /**
     * @return list<list<mixed>>
     */
    private function filasDesdeHoja(string $ruta, string $lector): array
    {
        try {
            $hojas = Excel::toArray(new HojaImport, $ruta, null, $lector);
        } catch (Throwable $error) {
            report($error);

            throw new ArchivoInvalido('No se pudo leer el archivo. Revisa que no esté dañado ni protegido con contraseña.');
        }

        return array_map(
            fn (array $fila) => array_map($this->numeroSiCorresponde(...), $fila),
            array_values($hojas[0] ?? []),
        );
    }

    /**
     * Los valores llegan como texto formateado: "1500" vuelve a ser número,
     * pero "007", "$1.500" o "15-03-2026" se quedan como texto.
     */
    private function numeroSiCorresponde(mixed $valor): mixed
    {
        if (! is_string($valor) || ! preg_match('/^-?(0|[1-9]\d*)(\.\d+)?$/', $valor)) {
            return $valor;
        }

        return str_contains($valor, '.') ? (float) $valor : (int) $valor;
    }

    /**
     * Acepta una lista de objetos, una lista de listas, o un objeto que
     * contenga una de esas listas (por ejemplo {"data": [...]}).
     *
     * @return list<list<mixed>>
     */
    private function filasDesdeJson(string $ruta): array
    {
        $contenido = file_get_contents($ruta);
        $contenido = preg_replace('/^\xEF\xBB\xBF/', '', (string) $contenido);

        try {
            $datos = json_decode($contenido, true, 64, JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            throw new ArchivoInvalido('El archivo JSON no es válido.');
        }

        if (is_array($datos) && ! array_is_list($datos)) {
            $listas = array_filter($datos, fn ($valor) => is_array($valor) && array_is_list($valor));
            $datos = $listas === [] ? [$datos] : reset($listas);
        }

        if (! is_array($datos) || $datos === []) {
            throw new ArchivoInvalido('El JSON debe contener una lista de registros.');
        }

        if (array_is_list($datos) && array_all($datos, fn ($fila) => is_array($fila) && array_is_list($fila))) {
            return array_map(fn (array $fila) => array_map($this->valorSimple(...), $fila), $datos);
        }

        $encabezados = [];
        foreach ($datos as $registro) {
            foreach (is_array($registro) ? array_keys($registro) : ['valor'] as $clave) {
                $encabezados[(string) $clave] = true;
            }
        }
        $encabezados = array_keys($encabezados);

        $filas = [$encabezados];
        foreach ($datos as $registro) {
            $registro = is_array($registro) ? $registro : ['valor' => $registro];
            $filas[] = array_map(fn (string $clave) => $this->valorSimple($registro[$clave] ?? null), $encabezados);
        }

        return $filas;
    }

    /**
     * @param  list<list<mixed>>  $filas
     */
    private function armarTabla(array $filas, string $nombre, string $extension): Tabla
    {
        $filas = array_values(array_filter(
            array_map(fn ($fila) => array_values((array) $fila), $filas),
            fn (array $fila) => ! $this->filaVacia($fila),
        ));

        if (count($filas) < 2) {
            throw new ArchivoInvalido('El archivo no tiene datos: necesita una fila de encabezados y al menos una fila más.');
        }

        if (count($filas) - 1 > self::MAXIMO_FILAS) {
            throw new ArchivoInvalido('El archivo tiene más de '.number_format(self::MAXIMO_FILAS, 0, ',', '.').' filas. Esta demo acepta hasta ese límite.');
        }

        $columnasConDatos = $this->ultimaColumnaConDatos($filas) + 1;
        $totalColumnas = min($columnasConDatos, self::MAXIMO_COLUMNAS);

        $filas = array_map(
            fn (array $fila) => array_map($this->valorSimple(...), array_pad(array_slice($fila, 0, $totalColumnas), $totalColumnas, null)),
            $filas,
        );

        return new Tabla(
            nombre: $nombre,
            formatoOrigen: $extension,
            encabezados: $this->encabezadosUnicos(array_shift($filas)),
            filas: $filas,
            columnasOmitidas: $columnasConDatos - $totalColumnas,
        );
    }

    /**
     * Los encabezados vacíos pasan a "Columna N" y los repetidos llevan "(2)", "(3)"...
     *
     * @param  list<mixed>  $primeraFila
     * @return list<string>
     */
    private function encabezadosUnicos(array $primeraFila): array
    {
        $usados = [];
        $encabezados = [];

        foreach ($primeraFila as $indice => $valor) {
            $base = trim((string) $valor);
            $base = $base === '' ? 'Columna '.($indice + 1) : $base;
            $encabezado = $base;

            for ($copia = 2; isset($usados[mb_strtolower($encabezado)]); $copia++) {
                $encabezado = "{$base} ({$copia})";
            }

            $usados[mb_strtolower($encabezado)] = true;
            $encabezados[] = $encabezado;
        }

        return $encabezados;
    }

    /**
     * @param  list<list<mixed>>  $filas
     */
    private function ultimaColumnaConDatos(array $filas): int
    {
        $ultima = 0;

        foreach ($filas as $fila) {
            for ($indice = count($fila) - 1; $indice > $ultima; $indice--) {
                if (! $this->celdaVacia($fila[$indice])) {
                    $ultima = $indice;
                    break;
                }
            }
        }

        return $ultima;
    }

    /**
     * @param  list<mixed>  $fila
     */
    private function filaVacia(array $fila): bool
    {
        return array_all($fila, $this->celdaVacia(...));
    }

    private function celdaVacia(mixed $valor): bool
    {
        return $valor === null || (is_string($valor) && trim($valor) === '');
    }

    /**
     * Deja cada celda como texto, número, booleano o null.
     */
    private function valorSimple(mixed $valor): string|int|float|bool|null
    {
        return match (true) {
            $valor === null, is_scalar($valor) => $valor,
            $valor instanceof \DateTimeInterface => $valor->format('Y-m-d H:i:s'),
            default => json_encode($valor, JSON_UNESCAPED_UNICODE),
        };
    }
}
