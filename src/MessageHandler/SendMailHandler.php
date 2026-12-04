<?php
namespace App\MessageHandler;

use App\Message\SendMailMessage;
use App\Service\TaskTracker;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\Stamp\RedeliveryStamp;
use Symfony\Component\Messenger\Envelope;

#[AsMessageHandler]
final class SendMailHandler
{
    public function __construct(private TaskTracker $tracker, private float $failureRate, private int $processingDelay) {}

    public function __invoke(SendMailMessage $message, Envelope $envelope): void
    {
        $task = $this->tracker->task($message->taskId, $message->roundId);
        if (!$task || in_array($task->status(), ['completed', 'failed', 'publish_failed'], true)) return;
        $attempt = 1 + ($envelope->last(RedeliveryStamp::class)?->getRetryCount() ?? 0);
        $this->tracker->transition($task, 'processing', 'processing', 'Worker rozpoczął przetwarzanie, próba '.$attempt.'.', null, $attempt);
        usleep(max(0, $this->processingDelay) * 1000);
        if (random_int(1, 1000000) <= (int) round($this->failureRate * 1000000)) {
            $error = 'Symulowany błąd przetwarzania.';
            $task->transition('processing', $error, $attempt);
            $this->tracker->event($task, 'processing_error', 'Błąd przetwarzania, Messenger podejmie retry.', $error);
            throw new \RuntimeException($error);
        }
        $this->tracker->transition($task, 'completed', 'completed', 'Handler zakończył pracę; Messenger potwierdza wiadomość ACK.', null, $attempt);
    }
}
