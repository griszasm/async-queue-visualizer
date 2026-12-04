<?php
namespace App\Service;

use App\Entity\Task;
use App\Entity\TaskEvent;
use Doctrine\ORM\EntityManagerInterface;

class TaskTracker
{
    public function __construct(private EntityManagerInterface $em) {}

    public function task(string $id, string $roundId): ?Task
    {
        return $this->em->getRepository(Task::class)->findOneBy(['id' => $id, 'roundId' => $roundId]);
    }

    public function event(Task $task, string $type, string $message, ?string $error = null): void
    {
        $this->em->persist(new TaskEvent($task->id(), $task->roundId(), $type, $message));
        $this->em->flush();
    }

    public function transition(Task $task, string $status, string $type, string $message, ?string $error = null, ?int $attempt = null): void
    {
        $task->transition($status, $error, $attempt);
        $this->event($task, $type, $message);
    }
}
