<?php
/**
 * SalaController
 *
 * Coordina las operaciones CRUD sobre las salas:
 * valida los datos de entrada, llama al SalaDataHandler
 * y prepara la respuesta con ApiResponse.
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\ApiResponse;
use App\DataHandlers\SalaDataHandler;
use App\Models\Sala;

class SalaController
{
    private SalaDataHandler $data;

    public function __construct()
    {
        $this->data = new SalaDataHandler();
    }

    /** GET /salas → 200 OK */
    public function index(): ApiResponse
    {
        $salas = $this->data->all();

        return ApiResponse::success(200, 'Salas obtenidas correctamente', $salas);
    }

    /** GET /salas/{id} → 200 OK | 400 | 404 */
    public function show(string $id): ApiResponse
    {
        $id = $this->parseId($id);
        if ($id === null) {
            return ApiResponse::error(400, 'El id debe ser un número entero positivo');
        }

        $sala = $this->data->find($id);
        if ($sala === null) {
            return ApiResponse::error(404, "No se ha encontrado la sala con id $id");
        }

        return ApiResponse::success(200, 'Sala obtenida correctamente', $sala);
    }

    /** POST /salas → 201 Created | 400 */
    public function store(): ApiResponse
    {
        $body = $this->getJsonBody();
        if ($body === null) {
            return ApiResponse::error(400, 'El cuerpo de la petición debe ser un JSON válido');
        }

        $errores = $this->validate($body);
        if ($errores !== []) {
            return ApiResponse::error(400, 'Los datos de la sala no son válidos', ['errores' => $errores]);
        }

        $sala = $this->data->create($this->toSala($body));

        return ApiResponse::success(201, 'Sala creada correctamente', $sala);
    }

    /** PUT /salas/{id} → 200 OK | 400 | 404 */
    public function update(string $id): ApiResponse
    {
        $id = $this->parseId($id);
        if ($id === null) {
            return ApiResponse::error(400, 'El id debe ser un número entero positivo');
        }

        $body = $this->getJsonBody();
        if ($body === null) {
            return ApiResponse::error(400, 'El cuerpo de la petición debe ser un JSON válido');
        }

        $errores = $this->validate($body);
        if ($errores !== []) {
            return ApiResponse::error(400, 'Los datos de la sala no son válidos', ['errores' => $errores]);
        }

        $sala = $this->data->update($id, $this->toSala($body));
        if ($sala === null) {
            return ApiResponse::error(404, "No se ha encontrado la sala con id $id");
        }

        return ApiResponse::success(200, 'Sala actualizada correctamente', $sala);
    }

    /** DELETE /salas/{id} → 204 No Content | 400 | 404 */
    public function destroy(string $id): ApiResponse
    {
        $id = $this->parseId($id);
        if ($id === null) {
            return ApiResponse::error(400, 'El id debe ser un número entero positivo');
        }

        if (!$this->data->delete($id)) {
            return ApiResponse::error(404, "No se ha encontrado la sala con id $id");
        }

        return ApiResponse::noContent();
    }

    // ------------------------------------------------------------------
    // Métodos auxiliares
    // ------------------------------------------------------------------

    /** Convierte el id de la URL a entero. Devuelve null si no es válido */
    private function parseId(string $id): ?int
    {
        if (!ctype_digit($id) || (int) $id < 1) {
            return null;
        }
        return (int) $id;
    }

    /** Lee el cuerpo de la petición y lo decodifica. Devuelve null si no es un objeto JSON */
    private function getJsonBody(): ?array
    {
        $raw  = file_get_contents('php://input');
        $data = json_decode($raw ?: '', true);

        return is_array($data) && !array_is_list($data) ? $data : null;
    }

    /** Comprueba los campos obligatorios. Devuelve la lista de errores (vacía si todo es correcto) */
    private function validate(array $body): array
    {
        $errores = [];

        if (!isset($body['nombre']) || !is_string($body['nombre']) || trim($body['nombre']) === '') {
            $errores[] = 'El campo "nombre" es obligatorio y debe ser un texto';
        }

        if (!isset($body['capacidad']) || !is_int($body['capacidad']) || $body['capacidad'] < 1) {
            $errores[] = 'El campo "capacidad" es obligatorio y debe ser un número entero mayor que 0';
        }

        if (!isset($body['ubicacion']) || !is_string($body['ubicacion']) || trim($body['ubicacion']) === '') {
            $errores[] = 'El campo "ubicacion" es obligatorio y debe ser un texto';
        }

        if (!array_key_exists('disponible', $body) || !in_array($body['disponible'], [true, false, 0, 1], true)) {
            $errores[] = 'El campo "disponible" es obligatorio y debe ser true/false (o 1/0)';
        }

        return $errores;
    }

    /** Crea un objeto Sala con los datos recibidos (el id se asigna después) */
    private function toSala(array $body): Sala
    {
        return Sala::fromArray([
            'id'         => 0,
            'nombre'     => $body['nombre'],
            'capacidad'  => $body['capacidad'],
            'ubicacion'  => $body['ubicacion'],
            'disponible' => $body['disponible'],
        ]);
    }
}
