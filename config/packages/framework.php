<?php
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use function Symfony\Component\DependencyInjection\Loader\Configurator\env;

return static function (ContainerConfigurator $container): void {
    $container->extension('framework', [
        'secret' => env('APP_SECRET'),
        'router' => ['utf8' => true],
        'session' => true,
        'messenger' => [
            'failure_transport' => 'failed',
            'buses' => [
                'messenger.bus.default' => ['middleware' => [App\Messenger\EnvelopeArgumentMiddleware::class]],
            ],
            'transports' => [
                'async' => [
                    'dsn' => env('MESSENGER_TRANSPORT_DSN'),
                    'options' => ['auto_setup' => true, 'confirm_timeout' => 1],
                    'retry_strategy' => [
                        'max_retries' => env('int:MAX_RETRIES'),
                        'delay' => env('int:RETRY_DELAY_MS'),
                        'multiplier' => env('float:RETRY_MULTIPLIER'),
                    ],
                ],
                'failed' => env('MESSENGER_FAILURE_DSN'),
            ],
            'routing' => [App\Message\SendMailMessage::class => 'async'],
        ],
    ]);
};
