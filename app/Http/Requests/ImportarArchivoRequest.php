<?php

namespace App\Http\Requests;

use App\Support\LectorDeTablas;
use Illuminate\Foundation\Http\FormRequest;

class ImportarArchivoRequest extends FormRequest
{
    public const int MAXIMO_KB = 2048;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'archivo' => [
                'required',
                'file',
                'max:'.self::MAXIMO_KB,
                'extensions:'.implode(',', LectorDeTablas::extensionesAceptadas()),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'archivo.required' => 'Elige un archivo para importar.',
            'archivo.file' => 'No se pudo subir el archivo. Inténtalo de nuevo.',
            'archivo.uploaded' => 'No se pudo subir el archivo. Inténtalo de nuevo.',
            'archivo.max' => 'El archivo pesa más de 2 MB.',
            'archivo.extensions' => 'Formato no soportado. Usa Excel (.xlsx, .xls), ODS, CSV o JSON.',
        ];
    }
}
