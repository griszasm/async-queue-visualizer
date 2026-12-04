<?php
namespace App\EventSubscriber;

use App\Message\SendMailMessage;
use App\Service\TaskTracker;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Messenger\Event\WorkerMessageFailedEvent;
use Symfony\Component\Messenger\Stamp\RedeliveryStamp;

final class MessageFailedSubscriber implements EventSubscriberInterface
{
    public function __construct(private TaskTracker $tracker, private int $maxRetries) {}

    public static function getSubscribedEvents(): array { return [WorkerMessageFailedEvent::class => ['onFailed', -200]]; }

    public function onFailed(WorkerMessageFailedEvent $event): void
    {
        $message = $event->getEnvelope()->getMessage();
        if (!$message instanceof SendMailMessage) return;
        $task = $this->tracker->task($message->taskId, $message->roundId);
        if (!$task || in_array($task->status(), ['completed', 'failed'], true)) return;
        $retryCount = $event->getEnvelope()->last(RedeliveryStamp::class)?->getRetryCount() ?? 0;
        if ($event->willRetry()) {
            $task->transition('retrying', $event->getThrowable()->getMessage(), $retryCount + 1);
            $this->tracker->event($task, 'retrying', sprintf('Błąd, retry %d/%d: %s', $retryCount + 1, $this->maxRetries, $event->getThrowable()->getMessage()));
            return;
        }
        $task->transition('failed', $event->getThrowable()->getMessage(), $retryCount + 1);
        $this->tracker->event($task, 'failed', 'Wyczerpano próby; wiadomość została zapisana w failure transport.');
    }
}
