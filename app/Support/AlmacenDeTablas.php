<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Guarda temporalmente la tabla importada por cada visitante.
 *
 * No hay usuarios: la sesión guarda el identificador del archivo, y solo
 * quien lo subió puede verlo. Los archivos se borran a la hora
 * (comando tablas:limpiar).
 */
class AlmacenDeTablas
{
    private const string CARPETA = 'tablas';

    private const string CLAVE_SESION = 'tabla_actual';

    public function guardar(Tabla $tabla): void
    {
        $this->olvidar();

        $id = (string) Str::uuid();
        Storage::put($this->ruta($id), json_encode($tabla->toArray(), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        session([self::CLAVE_SESION => $id]);
    }

    public function actual(): ?Tabla
    {
        $id = session(self::CLAVE_SESION);

        if (! is_string($id) || ! Str::isUuid($id) || ! Storage::exists($this->ruta($id))) {
            return null;
        }

        return Tabla::fromArray(json_decode(Storage::get($this->ruta($id)), true));
    }

    public function olvidar(): void
    {
        $id = session()->pull(self::CLAVE_SESION);

        if (is_string($id) && Str::isUuid($id)) {
            Storage::delete($this->ruta($id));
        }
    }

    /**
     * Borra las tablas guardadas hace más de los minutos indicados.
     */
    public function limpiarAntiguas(int $minutos = 60): int
    {
        $limite = now()->subMinutes($minutos)->getTimestamp();
        $borradas = 0;

        foreach (Storage::files(self::CARPETA) as $archivo) {
            if (Storage::lastModified($archivo) < $limite) {
                Storage::delete($archivo);
                $borradas++;
            }
        }

        return $borradas;
    }

    private function ruta(string $id): string
    {
        return self::CARPETA."/{$id}.json";
    }
}
