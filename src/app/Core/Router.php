<?php
/**
 * Router
 *
 * Guarda las rutas de la API (método HTTP + patrón de URL + controlador y método)
 * y, mediante match(), encuentra la ruta que corresponde a cada petición.
 * Admite rutas dinámicas con parámetros entre llaves, por ejemplo /salas/{id}.
 */

declare(strict_types=1);

namespace App\Core;

class Router
{
    /** Valor que devuelve match() cuando la URL existe pero no con ese método */
    public const METHOD_NOT_ALLOWED = 'METHOD_NOT_ALLOWED';

    /** @var array<string, array<int, array{pattern: string, controller: string, action: string}>> */
    private array $routes = [];

    public function get(string $path, string $controller, string $action): void
    {
        $this->add('GET', $path, $controller, $action);
    }

    public function post(string $path, string $controller, string $action): void
    {
        $this->add('POST', $path, $controller, $action);
    }

    public function put(string $path, string $controller, string $action): void
    {
        $this->add('PUT', $path, $controller, $action);
    }

    public function delete(string $path, string $controller, string $action): void
    {
        $this->add('DELETE', $path, $controller, $action);
    }

    /**
     * Registra una ruta. El patrón /salas/{id} se convierte en la expresión
     * regular #^/salas/(?P<id>[^/]+)$# para poder extraer el parámetro.
     */
    public function add(string $method, string $path, string $controller, string $action): void
    {
        $regex = preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $this->normalize($path));

        $this->routes[strtoupper($method)][] = [
            'pattern'    => '#^' . $regex . '$#',
            'controller' => $controller,
            'action'     => $action,
        ];
    }

    /**
     * Busca la ruta que coincide con el método y la URI de la petición.
     *
     * @return array{controller: string, action: string, params: array<string, string>}|string|null
     *         - array con controlador, acción y parámetros si hay coincidencia
     *         - METHOD_NOT_ALLOWED si la URL existe pero con otro método
     *         - null si la ruta no existe (404)
     */
    public function match(string $method, string $uri, string $basePath = ''): array|string|null
    {
        $method = strtoupper($method);

        // Nos quedamos solo con la ruta, sin la query string (?a=b)
        $path = parse_url($uri, PHP_URL_PATH) ?? '/';

        // Quitamos el prefijo de la carpeta y, si se llama a /index.php/..., también
        if ($basePath !== '' && str_starts_with($path, $basePath)) {
            $path = substr($path, strlen($basePath));
        }
        if (str_starts_with($path, '/index.php')) {
            $path = substr($path, strlen('/index.php'));
        }
        $path = $this->normalize(rawurldecode($path));

        // 1. Rutas del método solicitado
        foreach ($this->routes[$method] ?? [] as $route) {
            if (preg_match($route['pattern'], $path, $matches)) {
                // Solo los grupos con nombre ({id}), no los índices numéricos
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);

                return [
                    'controller' => $route['controller'],
                    'action'     => $route['action'],
                    'params'     => $params,
                ];
            }
        }

        // 2. ¿Existe la URL con otro método? → 405
        foreach ($this->routes as $otherMethod => $routes) {
            if ($otherMethod === $method) {
                continue;
            }
            foreach ($routes as $route) {
                if (preg_match($route['pattern'], $path)) {
                    return self::METHOD_NOT_ALLOWED;
                }
            }
        }

        // 3. No existe → 404
        return null;
    }

    /** Asegura que la ruta empieza por "/" y no termina en "/" (salvo la raíz) */
    private function normalize(string $path): string
    {
        $path = '/' . trim($path, '/');
        return $path;
    }
}
