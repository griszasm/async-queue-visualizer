<?php
namespace App\Tests\Unit;

use App\Entity\Task;
use PHPUnit\Framework\TestCase;

final class TaskLifecycleTest extends TestCase
{
    public function testStateCannotMoveBackwardsOrOverwriteTerminalResult(): void
    {
        $task = new Task('task-1', 'round');
        $task->transition('publishing');
        $task->transition('queued');
        $task->transition('processing', null, 2);
        $task->transition('queued');
        self::assertSame('processing', $task->status());
        $task->transition('completed', null, 2);
        $task->transition('failed', 'late delivery', 1);
        self::assertSame('completed', $task->status());
        self::assertSame(2, $task->attempts());
    }

    public function testProcessingAndPublishingFailuresRemainDistinct(): void
    {
        $task = new Task('task-1', 'round-a');
        $task->transition('publishing');
        $task->transition('publish_failed', 'broker unavailable');
        self::assertSame('publish_failed', $task->status());

        $other = new Task('task-1', 'round-b');
        $other->transition('queued');
        $other->transition('retrying', 'handler exception', 1);
        $other->transition('failed', 'handler exception', 4);
        self::assertSame('failed', $other->status());
        self::assertNotSame($task->roundId(), $other->roundId());
    }
}
