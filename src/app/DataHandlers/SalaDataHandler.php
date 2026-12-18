<?php
/**
 * SalaDataHandler
 *
 * Capa de acceso a datos: lee y escribe las salas en el fichero CSV
 * indicado en config.php (DATA_FILE).
 * Convierte cada fila del CSV en un objeto Sala y viceversa.
 *
 * Formato del CSV (separador ";", primera línea de cabecera):
 * id;nombre;capacidad;ubicacion;disponible
 */

declare(strict_types=1);

namespace App\DataHandlers;

use App\Models\Sala;
use RuntimeException;

class SalaDataHandler
{
    private const HEADERS = ['id', 'nombre', 'capacidad', 'ubicacion', 'disponible'];

    private string $file;

    public function __construct(string $file = DATA_FILE)
    {
        $this->file = $file;
    }

    /** @return Sala[] todas las salas */
    public function all(): array
    {
        return $this->read();
    }

    /** Devuelve la sala con ese id, o null si no existe */
    public function find(int $id): ?Sala
    {
        foreach ($this->read() as $sala) {
            if ($sala->getId() === $id) {
                return $sala;
            }
        }
        return null;
    }

    /** Guarda una sala nueva asignándole el siguiente id libre */
    public function create(Sala $sala): Sala
    {
        $salas = $this->read();

        $ids = array_map(fn(Sala $s) => $s->getId(), $salas);
        $sala->setId($ids === [] ? 1 : max($ids) + 1);

        $salas[] = $sala;
        $this->write($salas);

        return $sala;
    }

    /** Sustituye la sala con ese id. Devuelve la sala actualizada o null si no existe */
    public function update(int $id, Sala $nueva): ?Sala
    {
        $salas = $this->read();

        foreach ($salas as $i => $sala) {
            if ($sala->getId() === $id) {
                $nueva->setId($id);
                $salas[$i] = $nueva;
                $this->write($salas);
                return $nueva;
            }
        }
        return null;
    }

    /** Elimina la sala con ese id. Devuelve true si se ha borrado, false si no existía */
    public function delete(int $id): bool
    {
        $salas  = $this->read();
        $quedan = array_filter($salas, fn(Sala $sala) => $sala->getId() !== $id);

        if (count($quedan) === count($salas)) {
            return false;
        }

        $this->write(array_values($quedan));
        return true;
    }

    // ------------------------------------------------------------------
    // Lectura y escritura del fichero
    // ------------------------------------------------------------------

    /** @return Sala[] */
    private function read(): array
    {
        if (!file_exists($this->file)) {
            return [];
        }

        $handle = fopen($this->file, 'r');
        if ($handle === false) {
            throw new RuntimeException('No se puede abrir el fichero de datos');
        }

        flock($handle, LOCK_SH);

        $salas   = [];
        $headers = fgetcsv($handle, null, CSV_SEPARATOR, '"', '');

        while (($fila = fgetcsv($handle, null, CSV_SEPARATOR, '"', '')) !== false) {
            // Se ignoran las líneas vacías o incompletas
            if ($headers === false || count($fila) !== count($headers)) {
                continue;
            }
            $salas[] = Sala::fromArray(array_combine($headers, $fila));
        }

        flock($handle, LOCK_UN);
        fclose($handle);

        return $salas;
    }

    /** @param Sala[] $salas Sobrescribe el CSV con la lista de salas */
    private function write(array $salas): void
    {
        $handle = fopen($this->file, 'c');
        if ($handle === false) {
            throw new RuntimeException('No se puede escribir en el fichero de datos');
        }

        flock($handle, LOCK_EX);
        ftruncate($handle, 0);

        fputcsv($handle, self::HEADERS, CSV_SEPARATOR, '"', '');
        foreach ($salas as $sala) {
            fputcsv($handle, $sala->toCsvRow(), CSV_SEPARATOR, '"', '');
        }

        fflush($handle);
        flock($handle, LOCK_UN);
        fclose($handle);
    }
}
