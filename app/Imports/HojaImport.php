<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\Import;
use Maatwebsite\Excel\Concerns\WithCalculatedFormulas;
use Maatwebsite\Excel\Concerns\WithFormatData;

/**
 * Lee una hoja de cálculo como se ve en pantalla: fórmulas ya calculadas
 * y fechas con su formato, sin convertir la primera fila en claves
 * (de los encabezados se encarga LectorDeTablas).
 */
class HojaImport implements Import, WithCalculatedFormulas, WithFormatData {}
