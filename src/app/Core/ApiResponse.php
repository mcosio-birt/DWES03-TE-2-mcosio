<?php
/**
 * ApiResponse
 *
 * Construye las respuestas de la API con una estructura común:
 * {
 *   "status":  "success" | "error",
 *   "code":    código HTTP,
 *   "message": mensaje descriptivo,
 *   "data":    datos o null
 * }
 * y las envía con el código HTTP y la cabecera Content-Type adecuados.
 */

declare(strict_types=1);

namespace App\Core;

class ApiResponse
{
    private function __construct(
        private int $code,
        private ?array $body
    ) {
    }

    /** Respuesta correcta (200, 201...) */
    public static function success(int $code, string $message, mixed $data = null): self
    {
        return new self($code, [
            'status'  => 'success',
            'code'    => $code,
            'message' => $message,
            'data'    => $data,
        ]);
    }

    /** Respuesta de error (400, 404, 405, 500...) */
    public static function error(int $code, string $message, mixed $data = null): self
    {
        return new self($code, [
            'status'  => 'error',
            'code'    => $code,
            'message' => $message,
            'data'    => $data,
        ]);
    }

    /**
     * 204 No Content: el protocolo HTTP no permite cuerpo en esta respuesta,
     * así que solo se envía el código de estado.
     */
    public static function noContent(): self
    {
        return new self(204, null);
    }

    public function getCode(): int
    {
        return $this->code;
    }

    /** Envía cabeceras y cuerpo JSON al cliente */
    public function send(): void
    {
        http_response_code($this->code);

        if ($this->body === null) {
            return;
        }

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($this->body, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
