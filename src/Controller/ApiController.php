<?php
namespace App\Controller;

use App\Entity\Task;
use App\Entity\TaskEvent;
use App\Message\SendMailMessage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Messenger\MessageBusInterface;
use App\Util\Uuid;

#[Route('/api')]
final class ApiController extends AbstractController
{
    public function __construct(private EntityManagerInterface $em, private MessageBusInterface $bus, #[Autowire('%env(float:PUBLISH_FAILURE_RATE)%')] private float $publishFailureRate) {}

    #[Route('/round', methods: ['POST'])]
    public function newRound(): JsonResponse
    {
        return $this->json(['roundId' => Uuid::v4()]);
    }

    #[Route('/tasks', methods: ['POST'])]
    public function publish(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        if (!is_array($data) || !isset($data['roundId'], $data['taskId']) || !is_string($data['roundId']) || !is_string($data['taskId'])) return $this->json(['error' => 'roundId and taskId are required'], 400);
        if (!Uuid::isValid($data['roundId']) || !preg_match('/^task-\d{1,3}$/', $data['taskId'])) return $this->json(['error' => 'Invalid task or round identifier'], 400);
        $task = $this->em->getRepository(Task::class)->findOneBy(['id' => $data['taskId'], 'roundId' => $data['roundId']]);
        if ($task) return $this->json(['task' => $this->taskData($task)], 200);
        $task = new Task($data['taskId'], $data['roundId']);
        $task->transition('publishing');
        $this->em->persist($task);
        $this->record($task, 'publishing', 'Publikowanie wiadomości do RabbitMQ.');
        $this->em->flush();
        if (random_int(1, 1000000) <= (int) round($this->publishFailureRate * 1000000)) {
            $task->transition('publish_failed', 'Symulowany błąd publikacji.');
            $this->record($task, 'publish_failed', 'Publikacja nie powiodła się; wiadomość nie została wysłana.');
            $this->em->flush();
            return $this->json(['task' => $this->taskData($task)], 200);
        }
        try {
            $this->bus->dispatch(new SendMailMessage($task->id(), $task->roundId()));
            $task->transition('queued');
            $this->record($task, 'queued', 'Wiadomość przekazana do transportu async.');
        } catch (\Throwable $error) {
            $task->transition('publish_failed', $error->getMessage());
            $this->record($task, 'publish_failed', 'Błąd publikacji do brokera: '.$error->getMessage());
        }
        $this->em->flush();
        return $this->json(['task' => $this->taskData($task)]);
    }

    #[Route('/state/{roundId}', methods: ['GET'])]
    public function state(string $roundId): JsonResponse
    {
        if (!Uuid::isValid($roundId)) return $this->json(['error' => 'Invalid round identifier'], 400);
        $tasks = $this->em->getRepository(Task::class)->findBy(['roundId' => $roundId], ['createdAt' => 'ASC']);
        $events = $this->em->getRepository(TaskEvent::class)->findBy(['roundId' => $roundId], ['id' => 'DESC'], 60);
        $counts = ['queued' => 0, 'processing' => 0, 'completed' => 0, 'failed' => 0, 'retrying' => 0, 'publish_failed' => 0];
        foreach ($tasks as $task) {
            if (isset($counts[$task->status()])) $counts[$task->status()]++;
            if (in_array($task->status(), ['publishing', 'retrying'], true)) $counts['queued']++;
        }
        return $this->json(['tasks' => array_map(fn(Task $task) => $this->taskData($task), $tasks), 'counts' => $counts, 'events' => array_map(fn(TaskEvent $event) => $event->toArray(), $events)]);
    }

    private function record(Task $task, string $type, string $message): void { $this->em->persist(new TaskEvent($task->id(), $task->roundId(), $type, $message)); }

    private function taskData(Task $task): array
    {
        return ['id' => $task->id(), 'roundId' => $task->roundId(), 'status' => $task->status(), 'attempts' => $task->attempts(), 'updatedAt' => $task->updatedAt()->format(DATE_ATOM), 'lastError' => $task->lastError()];
    }
}
