<?php
/** @var \Slim\Interfaces\RouteCollectorProxyInterface $app */

use App\RedisLockService;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Message\StreamFactoryInterface;

$app->get('/', function (Request $request, Response $response, $args) {
    $response->getBody()->write(file_get_contents(__DIR__ . '/lock.html') ?: '');
    return $response->withHeader('Content-Type', 'text/html');
});

$app->post('/lock/{key}', function (Request $request, Response $response, $args) {
    $responseFactory = $this->get(ResponseFactoryInterface::class);
    $streamFactory = $this->get(StreamFactoryInterface::class);
    /** @var ResponseFactoryInterface $responseFactory */
    /** @var StreamFactoryInterface $streamFactory */

    $key = $args['key'] ?? null;
    if (empty($key)) {
        return $responseFactory->createResponse(400)
            ->withHeader('Content-Type', 'application/json')
            ->withBody($streamFactory->createStream('{"msg": "Invalid key!"}'));
    }
    $service = $this->get(RedisLockService::class);
    /** @var RedisLockService $service */
    $lockValue = $service->lock($key, null, 30, 10);

    if ($lockValue === false) {
        return $responseFactory->createResponse(200)
            ->withHeader('Content-Type', 'application/json')
            ->withBody($streamFactory->createStream('{"locked": false}'));
    }
    return $responseFactory->createResponse(200)
        ->withHeader('Content-Type', 'application/json')
        ->withBody($streamFactory->createStream('{"locked": true}'));
});

$app->get('/locked/{key}', function (Request $request, Response $response, $args) {
    $responseFactory = $this->get(ResponseFactoryInterface::class);
    $streamFactory = $this->get(StreamFactoryInterface::class);
    /** @var ResponseFactoryInterface $responseFactory */
    /** @var StreamFactoryInterface $streamFactory */

    $key = $args['key'] ?? null;
    if (empty($key)) {
        return $responseFactory->createResponse(400)
            ->withHeader('Content-Type', 'application/json')
            ->withBody($streamFactory->createStream('{"msg": "Invalid key!"}'));
    }
    $service = $this->get(RedisLockService::class);
    /** @var RedisLockService $service */

    $isLocked = $service->exists($key);

    if ($isLocked === false) {
        return $responseFactory->createResponse(200)
            ->withHeader('Content-Type', 'application/json')
            ->withBody($streamFactory->createStream('{"locked": false}'));
    }
    return $responseFactory->createResponse(200)
        ->withHeader('Content-Type', 'application/json')
        ->withBody($streamFactory->createStream('{"locked": true}'));
});