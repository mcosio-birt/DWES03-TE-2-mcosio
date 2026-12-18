<?php
/**
 * Rutas de la API ReservaHub
 *
 * Cada ruta asocia un método HTTP y un endpoint con un método del controlador.
 * Este fichero se carga desde index.php, donde ya existe $router.
 *
 * @var \App\Core\Router $router
 */

declare(strict_types=1);

use App\Controllers\SalaController;

$router->get('/salas',         SalaController::class, 'index');   // GET all
$router->get('/salas/{id}',    SalaController::class, 'show');    // GET by id
$router->post('/salas',        SalaController::class, 'store');   // POST
$router->put('/salas/{id}',    SalaController::class, 'update');  // PUT
$router->delete('/salas/{id}', SalaController::class, 'destroy'); // DELETE
