<?php
namespace App\Messenger;

use App\Message\SendMailMessage;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Middleware\MiddlewareInterface;
use Symfony\Component\Messenger\Middleware\StackInterface;
use Symfony\Component\Messenger\Stamp\HandlerArgumentsStamp;

// Messenger passes only the message to handlers; SendMailHandler also needs the envelope to read RedeliveryStamp.
final class EnvelopeArgumentMiddleware implements MiddlewareInterface
{
    public function handle(Envelope $envelope, StackInterface $stack): Envelope
    {
        if ($envelope->getMessage() instanceof SendMailMessage) $envelope = $envelope->with(new HandlerArgumentsStamp([$envelope]));
        return $stack->next()->handle($envelope, $stack);
    }
}
