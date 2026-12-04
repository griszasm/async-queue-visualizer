<?php
namespace App\Tests\Unit;

use App\Entity\Task;
use App\Message\SendMailMessage;
use App\MessageHandler\SendMailHandler;
use App\Service\TaskTracker;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Stamp\RedeliveryStamp;

final class SendMailHandlerTest extends TestCase
{
    public function testSuccessfulHandlingCompletesTask(): void
    {
        [$handler, $task] = $this->handler(0.0);
        $handler(new SendMailMessage('task-1', 'round'), new Envelope(new SendMailMessage('task-1', 'round')));
        self::assertSame('completed', $task->status());
        self::assertSame(1, $task->attempts());
    }

    public function testProcessingErrorLeavesTaskReadyForMessengerRetry(): void
    {
        [$handler, $task] = $this->handler(1.0);
        $envelope = new Envelope(new SendMailMessage('task-1', 'round'), [new RedeliveryStamp(1)]);
        try { $handler($envelope->getMessage(), $envelope); self::fail('Expected a simulated processing error'); }
        catch (\RuntimeException $exception) { self::assertSame('Symulowany błąd przetwarzania.', $exception->getMessage()); }
        self::assertSame('processing', $task->status());
        self::assertSame(2, $task->attempts());
    }

    private function handler(float $failureRate): array
    {
        $task = new Task('task-1', 'round');
        $task->transition('queued');
        $tracker = new class($task) extends TaskTracker {
            public function __construct(private Task $task) {}
            public function task(string $id, string $roundId): ?Task { return $this->task; }
            public function event(Task $task, string $type, string $message, ?string $error = null): void {}
            public function transition(Task $task, string $status, string $type, string $message, ?string $error = null, ?int $attempt = null): void { $task->transition($status, $error, $attempt); }
        };
        return [new SendMailHandler($tracker, $failureRate, 0), $task];
    }
}
