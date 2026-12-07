<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $tabla->nombre }}</title>
    <style>
        body { font-family: "DejaVu Sans", sans-serif; font-size: 10px; color: #1e293b; }
        h1 { font-size: 16px; margin: 0; }
        .detalle { color: #64748b; margin: 4px 0 14px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #f1f5f9; text-align: left; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 7px; }
        thead { display: table-header-group; }
        .numero { text-align: right; }
    </style>
</head>
<body>
    <h1>{{ $tabla->nombre }}</h1>
    <p class="detalle">{{ $tabla->totalFilas() }} filas · generado el {{ now()->format('d-m-Y H:i') }}</p>

    <table>
        <thead>
            <tr>
                @foreach ($tabla->encabezados as $encabezado)
                    <th>{{ $encabezado }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($tabla->filas as $fila)
                <tr>
                    @foreach ($fila as $valor)
                        <td @class(['numero' => is_int($valor) || is_float($valor)])>{{ is_bool($valor) ? ($valor ? 'Sí' : 'No') : $valor }}</td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
