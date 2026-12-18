<?php
/**
 * Modelo Sala
 *
 * Representa una sala o espacio de trabajo.
 * Implementa JsonSerializable para que json_encode() sepa
 * cómo convertir el objeto a JSON.
 */

declare(strict_types=1);

namespace App\Models;

use JsonSerializable;

class Sala implements JsonSerializable
{
    public function __construct(
        private int $id,
        private string $nombre,
        private int $capacidad,
        private string $ubicacion,
        private bool $disponible
    ) {
    }

    /** Crea una Sala a partir de un array asociativo (fila del CSV o JSON recibido) */
    public static function fromArray(array $datos): self
    {
        return new self(
            (int) $datos['id'],
            trim((string) $datos['nombre']),
            (int) $datos['capacidad'],
            trim((string) $datos['ubicacion']),
            (bool) (int) $datos['disponible']
        );
    }

    /** Devuelve los valores en el orden de las columnas del CSV */
    public function toCsvRow(): array
    {
        return [
            $this->id,
            $this->nombre,
            $this->capacidad,
            $this->ubicacion,
            $this->disponible ? 1 : 0,
        ];
    }

    /** Datos que se envían en las respuestas JSON */
    public function jsonSerialize(): array
    {
        return [
            'id'         => $this->id,
            'nombre'     => $this->nombre,
            'capacidad'  => $this->capacidad,
            'ubicacion'  => $this->ubicacion,
            'disponible' => $this->disponible,
        ];
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }
}
