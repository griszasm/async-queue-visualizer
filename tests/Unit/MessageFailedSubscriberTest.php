<?php
namespace App\Tests\Unit;

use App\Entity\Task;
use App\EventSubscriber\MessageFailedSubscriber;
use App\Message\SendMailMessage;
use App\Service\TaskTracker;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Event\WorkerMessageFailedEvent;
use Symfony\Component\Messenger\Stamp\RedeliveryStamp;

final class MessageFailedSubscriberTest extends TestCase
{
    public function testFailureMarkedForRetryLeavesTaskRetrying(): void
    {
        [$subscriber, $task] = $this->subscriber();
        $event = new WorkerMessageFailedEvent(new Envelope(new SendMailMessage('task-1', 'round')), 'async', new \RuntimeException('temporary'));
        $event->setForRetry();

        $subscriber->onFailed($event);

        self::assertSame('retrying', $task->status());
        self::assertSame(1, $task->attempts());
    }

    public function testExhaustedFailureMarksTaskFailed(): void
    {
        [$subscriber, $task] = $this->subscriber();
        $message = new SendMailMessage('task-1', 'round');
        $envelope = new Envelope($message, [new RedeliveryStamp(3)]);
        $event = new WorkerMessageFailedEvent($envelope, 'async', new \RuntimeException('permanent'));

        $subscriber->onFailed($event);

        self::assertSame('failed', $task->status());
        self::assertSame(4, $task->attempts());
        self::assertSame('permanent', $task->lastError());
    }

    private function subscriber(): array
    {
        $task = new Task('task-1', 'round');
        $task->transition('queued');
        $tracker = new class($task) extends TaskTracker {
            public function __construct(private Task $task) {}
            public function task(string $id, string $roundId): ?Task { return $this->task; }
            public function event(Task $task, string $type, string $message, ?string $error = null): void {}
        };
        return [new MessageFailedSubscriber($tracker, 3), $task];
    }
}
