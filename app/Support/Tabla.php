<?php

namespace App\Support;

/**
 * Datos de un archivo importado: un nombre, los encabezados y las filas.
 *
 * Cada fila es una lista de valores alineada con los encabezados.
 */
final readonly class Tabla
{
    /**
     * @param  list<string>  $encabezados
     * @param  list<list<string|int|float|bool|null>>  $filas
     * @param  int  $columnasOmitidas  Columnas del archivo que quedaron fuera por el límite.
     */
    public function __construct(
        public string $nombre,
        public string $formatoOrigen,
        public array $encabezados,
        public array $filas,
        public int $columnasOmitidas = 0,
    ) {}

    /**
     * Las filas como objetos {encabezado: valor}, para exportar a JSON.
     *
     * @return list<array<string, mixed>>
     */
    public function comoRegistros(): array
    {
        return array_map(
            fn (array $fila) => array_combine($this->encabezados, $fila),
            $this->filas,
        );
    }

    public function totalFilas(): int
    {
        return count($this->filas);
    }

    /**
     * @return array{nombre: string, formatoOrigen: string, encabezados: list<string>, filas: list<list<mixed>>, columnasOmitidas: int}
     */
    public function toArray(): array
    {
        return [
            'nombre' => $this->nombre,
            'formatoOrigen' => $this->formatoOrigen,
            'encabezados' => $this->encabezados,
            'filas' => $this->filas,
            'columnasOmitidas' => $this->columnasOmitidas,
        ];
    }

    /**
     * @param  array{nombre: string, formatoOrigen: string, encabezados: list<string>, filas: list<list<mixed>>, columnasOmitidas?: int}  $datos
     */
    public static function fromArray(array $datos): self
    {
        return new self(
            $datos['nombre'],
            $datos['formatoOrigen'],
            $datos['encabezados'],
            $datos['filas'],
            $datos['columnasOmitidas'] ?? 0,
        );
    }
}
