<?php

declare(strict_types=1);
 ini_set('display_errors',1);
 error_reporting(E_ALL);
 use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\RequestHandlerInterface as RequestHandler;
use Middleware\JwtMiddleware;
use Slim\Factory\AppFactory;

require __DIR__ ."/vendor/autoload.php";

$app = AppFactory::create();
$dotenv = \Dotenv\Dotenv::createImmutable(__DIR__ ."/");
$dotenv->safeLoad();


$jwtMiddleware = new JwtMiddleware();

$app->options('/{routes:.+}', function(Request $request, Response $response) {
    $origin = $request->getHeaderLine('Origin');

    // Allow only your frontend
    if ($origin === 'http://localhost:8080') {
        $response = $response
            ->withHeader('Access-Control-Allow-Origin', $origin)
            ->withHeader('Access-Control-Allow-Headers', 'X-Requested-With, Content-Type, Accept, Origin, Authorization')
            ->withHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, PATCH, OPTIONS')
            ->withHeader('Access-Control-Allow-Credentials', 'true');
    }

    return $response;
});

$app->add(function (Request $request, RequestHandler $handler): Response {
    $response = $handler->handle($request);

    $origin = $request->getHeaderLine('Origin');

    // Allow only your frontend
    if ($origin === 'http://localhost:8080') {
        $response = $response
            ->withHeader('Access-Control-Allow-Origin', $origin)
            ->withHeader('Access-Control-Allow-Headers', 'X-Requested-With, Content-Type, Accept, Origin, Authorization')
            ->withHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, PATCH, OPTIONS')
            ->withHeader('Access-Control-Allow-Credentials', 'true');
    }

    return $response;
});

$app->post('/api/v1/register', [Repositories\UserRepository::class, 'create']);
$app->post('/api/v1/login', [Repositories\UserRepository::class,'login']);
$app->post('/api/v1/refresh', [Repositories\UserRepository::class,'refresh']);

$app->get('/api/v1/joke/{user_id}', [Repositories\JokesRepository::class, 'get'])->add($jwtMiddleware);
$app->post('/api/v1/joke', [Repositories\JokesRepository::class,'create'])->add($jwtMiddleware);
$app->patch('/api/v1/joke', [Repositories\JokesRepository::class, 'like'])->add($jwtMiddleware);

$app->run();