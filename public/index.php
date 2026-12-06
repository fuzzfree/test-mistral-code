<?php

declare(strict_types=1);

use App\Controller\HomeController;
use App\Controller\WeatherController;
use App\Persistence\FileCache;
use App\RemoteCall\BuiltInHttpFetcher;
use App\RemoteCall\HttpFetcher;
use CuyZ\Valinor\Mapper\TreeMapper;
use CuyZ\Valinor\MapperBuilder;
use DI\ContainerBuilder;
use Psr\SimpleCache\CacheInterface;
use Slim\Factory\AppFactory;

use function DI\autowire;

require __DIR__ . '/../vendor/autoload.php';

$definitions = [
    HttpFetcher::class => autowire(BuiltInHttpFetcher::class),
    CacheInterface::class => static fn (): FileCache => new FileCache(sys_get_temp_dir() . '/test-mistral-code-cache'),
    TreeMapper::class => static fn (): TreeMapper => (new MapperBuilder())
        ->allowSuperfluousKeys()
        ->mapper(),
];

$container = (new ContainerBuilder())
    ->useAutowiring(true)
    ->addDefinitions($definitions)
    ->build();

AppFactory::setContainer($container);

$app = AppFactory::create();

$app->addErrorMiddleware(true, true, true);

$app->get('/', HomeController::class);
$app->get('/weather', [WeatherController::class, 'weather']);

$app->run();
