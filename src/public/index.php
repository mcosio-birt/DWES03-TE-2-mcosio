<?php
/**
 * ReservaHub API - Front Controller
 *
 * Punto único de entrada de todas las peticiones HTTP.
 * 1. Recoge el método y la URI de la petición ($_SERVER['REQUEST_URI']).
 * 2. Pide al Router que la resuelva (método match).
 * 3. Carga dinámicamente el controlador indicado y ejecuta su método.
 * 4. Envía al cliente la respuesta JSON que devuelve el controlador.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once BASE_PATH . '/app/Core/ApiResponse.php';
require_once BASE_PATH . '/app/Core/Router.php';
require_once BASE_PATH . '/app/Models/Sala.php';
require_once BASE_PATH . '/app/DataHandlers/SalaDataHandler.php';
require_once BASE_PATH . '/app/Controllers/SalaController.php';

use App\Core\ApiResponse;
use App\Core\Router;

// Los errores se devuelven siempre en JSON, nunca como HTML
ini_set('display_errors', '0');

try {
    // Registro de rutas
    $router = new Router();
    require BASE_PATH . '/config/routes.php';

    // Datos de la petición
    $method = $_SERVER['REQUEST_METHOD'];
    $uri    = $_SERVER['REQUEST_URI'];

    // Si la API está en una subcarpeta (p. ej. /DWES03/src/public), se quita ese prefijo
    $basePath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');

    // El Router decide qué controlador y qué método se ejecutan
    $route = $router->match($method, $uri, $basePath);

    if ($route === null) {
        $response = ApiResponse::error(404, 'Ruta no encontrada: ' . $method . ' ' . parse_url($uri, PHP_URL_PATH));
    } elseif ($route === Router::METHOD_NOT_ALLOWED) {
        $response = ApiResponse::error(405, 'Método ' . $method . ' no permitido en esta ruta');
    } else {
        // Carga dinámica del controlador y del método
        $controllerClass = $route['controller'];
        $action          = $route['action'];

        $controller = new $controllerClass();
        $response   = $controller->$action(...array_values($route['params']));
    }
} catch (Throwable $e) {
    $response = ApiResponse::error(500, 'Error interno del servidor');
}

$response->send();
