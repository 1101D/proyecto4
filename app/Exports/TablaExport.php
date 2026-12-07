<?php

namespace App\Exports;

use App\Support\Tabla;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomCsvSettings;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Exporta una Tabla a Excel o CSV.
 *
 * El texto que empieza con "=" se guarda como texto, nunca como fórmula,
 * para que un archivo subido no pueda meter fórmulas en lo que se descarga.
 */
class TablaExport extends DefaultValueBinder implements FromArray, ShouldAutoSize, WithCustomCsvSettings, WithCustomValueBinder, WithHeadings, WithStyles
{
    public function __construct(private readonly Tabla $tabla) {}

    public function array(): array
    {
        return $this->tabla->filas;
    }

    public function headings(): array
    {
        return $this->tabla->encabezados;
    }

    /**
     * Encabezados en negrita.
     */
    public function styles(Worksheet $sheet): ?array
    {
        return [1 => ['font' => ['bold' => true]]];
    }

    /**
     * BOM para que Excel abra bien las tildes y la ñ del CSV.
     */
    public function getCsvSettings(): array
    {
        return ['use_bom' => true];
    }

    public function bindValue(Cell $cell, mixed $value): bool
    {
        if (is_string($value) && str_starts_with($value, '=')) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }
}
