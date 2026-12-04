<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'task_event')]
#[ORM\Index(name: 'idx_event_round', columns: ['round_id', 'id'])]
class TaskEvent
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column(type: 'integer')]
    private ?int $id = null;
    #[ORM\Column(name: 'task_id', type: 'string', length: 36)]
    private string $taskId;
    #[ORM\Column(name: 'round_id', type: 'string', length: 36)]
    private string $roundId;
    #[ORM\Column(name: 'event_type', type: 'string', length: 40)]
    private string $type;
    #[ORM\Column(type: 'text')]
    private string $message;
    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    public function __construct(string $taskId, string $roundId, string $type, string $message)
    {
        $this->taskId = $taskId; $this->roundId = $roundId; $this->type = $type; $this->message = $message; $this->createdAt = new \DateTimeImmutable();
    }
    public function toArray(): array { return ['taskId' => $this->taskId, 'roundId' => $this->roundId, 'type' => $this->type, 'message' => $this->message, 'at' => $this->createdAt->format(DATE_ATOM)]; }
}
