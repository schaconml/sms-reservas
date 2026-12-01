<?php

use App\Controllers\MesaController;
use App\Controllers\ReservaController;
use App\Middleware\AuthMiddleware;
use App\Middleware\RoleMiddleware;
use Slim\App;

// Solo relaciona cada ruta con su metodo; sin logica propia
// POST/PUT /mesas exigen administrador; PATCH estado lo valida el servicio
return function (
    App $app,
    MesaController $mesas,
    ReservaController $reservas,
    AuthMiddleware $auth,
    RoleMiddleware $soloAdmin
): void {
    $app->get('/mesas', [$mesas, 'listar'])->add($auth);
    $app->get('/mesas/{id:[0-9]+}', [$mesas, 'obtener'])->add($auth);
    $app->post('/mesas', [$mesas, 'crear'])->add($soloAdmin)->add($auth);
    $app->put('/mesas/{id:[0-9]+}', [$mesas, 'actualizar'])->add($soloAdmin)->add($auth);
    $app->patch('/mesas/{id:[0-9]+}/estado', [$mesas, 'cambiarEstado'])->add($auth);

    $app->get('/reservas', [$reservas, 'listar'])->add($auth);
    $app->get('/reservas/{id:[0-9]+}', [$reservas, 'obtener'])->add($auth);
    $app->post('/reservas', [$reservas, 'crear'])->add($auth);
    $app->put('/reservas/{id:[0-9]+}', [$reservas, 'actualizar'])->add($auth);
    $app->patch('/reservas/{id:[0-9]+}/estado', [$reservas, 'cambiarEstado'])->add($auth);
    $app->patch('/reservas/{id:[0-9]+}/cancelar', [$reservas, 'cancelar'])->add($auth);
};
