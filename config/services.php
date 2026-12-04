<?php
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use function Symfony\Component\DependencyInjection\Loader\Configurator\env;

return static function (ContainerConfigurator $container): void {
    $services = $container->services()->defaults()->autowire()->autoconfigure();
    $services->load('App\\', '../src/')->exclude('../src/{Entity,Kernel.php}');
    $services->set(App\MessageHandler\SendMailHandler::class)
        ->arg('$failureRate', env('float:PROCESS_FAILURE_RATE'))
        ->arg('$processingDelay', env('int:PROCESSING_DELAY_MS'));
    $services->set(App\EventSubscriber\MessageFailedSubscriber::class)
        ->arg('$maxRetries', env('int:MAX_RETRIES'));
    $services->set(App\Controller\ApiController::class)
        ->arg('$publishFailureRate', env('float:PUBLISH_FAILURE_RATE'));
};
