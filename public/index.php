<?php
date_default_timezone_set('America/Bogota');

use App\Controllers\MesaController;
use App\Controllers\ReservaController;
use App\Middleware\AuthMiddleware;
use App\Middleware\RoleMiddleware;
use App\Services\MesaService;
use App\Services\ReservaService;
use App\Support\ErrorHandler;
use App\Support\JsonResponse;
use Dotenv\Dotenv;
use Slim\Factory\AppFactory;

require __DIR__ . '/../vendor/autoload.php';

// Carga variables .env (DB_DATABASE=db_restaurante_reservas + AUTH_DB_DATABASE)
Dotenv::createImmutable(__DIR__ . '/..')->safeLoad();

require __DIR__ . '/../app/Config/database.php';

// Ensamblaje de dependencias: los servicios entran a los controladores por constructor (DIP)
$json = new JsonResponse();
$mesaCtrl = new MesaController(new MesaService(), $json);
$reservaCtrl = new ReservaController(new ReservaService(), $json);

// Middlewares en orden LIFO: el ultimo que se agrega es el primero que se ejecuta
$app = AppFactory::create();
$fabrica = $app->getResponseFactory();

$auth = new AuthMiddleware($json, $fabrica);
$soloAdmin = new RoleMiddleware($json, $fabrica, ['administrador']);

$app->addBodyParsingMiddleware();
$app->addRoutingMiddleware();

$rutas = require __DIR__ . '/../app/Routes/api.php';
$rutas($app, $mesaCtrl, $reservaCtrl, $auth, $soloAdmin);

$cors = require __DIR__ . '/../app/Config/cors.php';
$cors($app);

$errores = $app->addErrorMiddleware(true, true, true);
$errores->setDefaultErrorHandler(new ErrorHandler($json, $fabrica));

$app->run();
