<?php

require __DIR__ . '/vendor/autoload.php';

use App\RedisLockService;
use Nyholm\Psr7\Response;
use Nyholm\Psr7\Factory\Psr17Factory;
use DI\Container;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ServerRequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\UploadedFileFactoryInterface;
use Psr\Http\Message\UriFactoryInterface;
use RoadRunner\Lock\LockIdGeneratorInterface;
use RoadRunner\Lock\UuidLockIdGenerator;
use Slim\Factory\AppFactory;
use Spiral\Goridge\RPC\RPC;
use Spiral\Goridge\RPC\RPCInterface;
use Spiral\RoadRunner\Worker;
use Spiral\RoadRunner\Http\PSR7Worker;


$worker = Worker::create();
$factory = new Psr17Factory();

$psr7 = new PSR7Worker($worker, $factory, $factory, $factory);

while (true) {
    try {
        $request = $psr7->waitRequest();
        if ($request === null) {
            break;
        }
    } catch (\Throwable $e) {
        $psr7->respond(new Response(400));
        continue;
    }

    try {


        // Create Container using PHP-DI
        $container = new Container();

        $container->set(RequestFactoryInterface::class, $factory);
        $container->set(ResponseFactoryInterface::class, $factory);
        $container->set(ServerRequestFactoryInterface::class, $factory);
        $container->set(StreamFactoryInterface::class, $factory);
        $container->set(UploadedFileFactoryInterface::class, $factory);
        $container->set(UriFactoryInterface::class, $factory);

        $container->set(RPCInterface::class, static fn() => RPC::create('tcp://127.0.0.1:6001'));

        $container->set(LockIdGeneratorInterface::class, static fn () => new UuidLockIdGenerator());

        $container->set(RedisLockService::class, static function (RPCInterface $RPC, LockIdGeneratorInterface $idGenerator) {
            return new RedisLockService($RPC, $idGenerator);
        });

        AppFactory::setContainer($container);

        $app = AppFactory::create();
        $app->addErrorMiddleware(true, true, true);
        $app->addRoutingMiddleware();
        require __DIR__ .'/routes.php';

        $psr7->respond($app->handle($request));
    } catch (\Throwable $e) {
        $psr7->respond(new Response(500, [], 'Something Went Wrong!'));
    }
}