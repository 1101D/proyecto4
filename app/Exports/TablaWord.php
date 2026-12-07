<?php

namespace App\Exports;

use App\Support\Tabla;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Shared\Converter;

/**
 * Exporta una Tabla a un documento Word (.docx) con título y tabla.
 */
class TablaWord
{
    public function __construct(private readonly Tabla $tabla) {}

    /**
     * Crea el .docx en un archivo temporal y devuelve su ruta.
     */
    public function guardarTemporal(): string
    {
        $documento = new PhpWord;
        $documento->setDefaultFontName('Calibri');
        $documento->setDefaultFontSize(10);

        $seccion = $documento->addSection([
            'marginLeft' => (int) Converter::cmToTwip(2),
            'marginRight' => (int) Converter::cmToTwip(2),
        ]);

        $seccion->addText($this->tabla->nombre, ['size' => 16, 'bold' => true]);
        $seccion->addText(
            $this->tabla->totalFilas().' filas · generado el '.now()->format('d-m-Y H:i'),
            ['color' => '6B7280'],
            ['spaceAfter' => Converter::pointToTwip(12)],
        );

        $tabla = $seccion->addTable([
            'borderSize' => 4,
            'borderColor' => 'D1D5DB',
            'cellMargin' => 80,
            'width' => (int) Converter::cmToTwip(17),
            'unit' => 'dxa',
        ]);

        $tabla->addRow(null, ['tblHeader' => true]);
        foreach ($this->tabla->encabezados as $encabezado) {
            $tabla->addCell(null, ['bgColor' => 'F3F4F6'])->addText($encabezado, ['bold' => true]);
        }

        foreach ($this->tabla->filas as $fila) {
            $tabla->addRow();
            foreach ($fila as $valor) {
                $tabla->addCell()->addText($this->texto($valor));
            }
        }

        $ruta = tempnam(sys_get_temp_dir(), 'tabla').'.docx';
        IOFactory::createWriter($documento, 'Word2007')->save($ruta);

        return $ruta;
    }

    private function texto(mixed $valor): string
    {
        return match (true) {
            $valor === null => '',
            is_bool($valor) => $valor ? 'Sí' : 'No',
            default => (string) $valor,
        };
    }
}
