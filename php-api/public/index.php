<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Composition\Container;
use App\Presentation\Http\Response;

$container = Container::build();

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

try {
    if ($method === 'GET' && $path === '/health') {
        Response::json(200, ['ok' => true]);
        return;
    }

    // Users
    if ($method === 'POST' && $path === '/users') {
        $body = Response::jsonBody();
        $user = $container->usersController()->create($body);
        Response::json(201, ['user' => $user]);
        return;
    }
    if ($method === 'GET' && $path === '/users') {
        Response::json(200, ['users' => $container->usersController()->list()]);
        return;
    }
    if ($method === 'POST' && preg_match('#^/users/([^/]+)/credits/grant$#', $path, $m)) {
        $body = Response::jsonBody();
        $result = $container->usersController()->grantCredits($m[1], $body);
        Response::json(200, $result);
        return;
    }

    // Resources
    if ($method === 'POST' && $path === '/resources') {
        $body = Response::jsonBody();
        $resource = $container->resourcesController()->create($body);
        Response::json(201, ['resource' => $resource]);
        return;
    }
    if ($method === 'GET' && $path === '/resources') {
        Response::json(200, ['resources' => $container->resourcesController()->list()]);
        return;
    }

    // Reservations
    if ($method === 'POST' && $path === '/reservations') {
        $body = Response::jsonBody();
        $result = $container->reservationsController()->create($body);
        Response::json(201, $result);
        return;
    }
    if ($method === 'POST' && preg_match('#^/reservations/([^/]+)/cancel$#', $path, $m)) {
        $result = $container->reservationsController()->cancel($m[1]);
        Response::json(200, $result);
        return;
    }
    if ($method === 'GET' && preg_match('#^/reservations/by-user/([^/]+)$#', $path, $m)) {
        Response::json(200, ['reservations' => $container->reservationsController()->byUser($m[1])]);
        return;
    }
    if ($method === 'GET' && preg_match('#^/reservations/balance/([^/]+)$#', $path, $m)) {
        Response::json(200, $container->reservationsController()->balance($m[1]));
        return;
    }

    Response::json(404, ['error' => ['code' => 'NOT_FOUND', 'message' => 'Route not found.']]);
} catch (Throwable $e) {
    $handler = $container->errorHandler();
    $handler->handle($e);
}

