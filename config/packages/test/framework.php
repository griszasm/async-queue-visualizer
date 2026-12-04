<?php
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use App\MessageHandler\SendMailHandler;

return static function (ContainerConfigurator $container): void {
    $container->extension('framework', ['test' => true]);
    $container->extension('framework', [
        'messenger' => [
            'transports' => [
                'async' => ['dsn' => 'in-memory://'],
                'failed' => ['dsn' => 'in-memory://'],
            ],
        ],
    ]);
    $container->services()->set(SendMailHandler::class)->arg('$failureRate', 1.0)->arg('$processingDelay', 0);
};
