<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'task')]
#[ORM\Index(name: 'idx_task_round', columns: ['round_id', 'created_at'])]
class Task
{
    #[ORM\Id]
    #[ORM\Column(type: 'string', length: 36)]
    private string $id;
    #[ORM\Id]
    #[ORM\Column(name: 'round_id', type: 'string', length: 36)]
    private string $roundId;
    #[ORM\Column(type: 'string', length: 32)]
    private string $status = 'idle';
    #[ORM\Column(type: 'integer')]
    private int $attempts = 0;
    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;
    #[ORM\Column(name: 'updated_at', type: 'datetime_immutable')]
    private \DateTimeImmutable $updatedAt;
    #[ORM\Column(name: 'last_error', type: 'text', nullable: true)]
    private ?string $lastError = null;

    public function __construct(string $id, string $roundId)
    {
        $this->id = $id;
        $this->roundId = $roundId;
        $this->createdAt = $this->updatedAt = new \DateTimeImmutable();
    }

    public function id(): string { return $this->id; }
    public function roundId(): string { return $this->roundId; }
    public function status(): string { return $this->status; }
    public function attempts(): int { return $this->attempts; }
    public function createdAt(): \DateTimeImmutable { return $this->createdAt; }
    public function updatedAt(): \DateTimeImmutable { return $this->updatedAt; }
    public function lastError(): ?string { return $this->lastError; }

    public function transition(string $status, ?string $error = null, ?int $attempt = null): void
    {
        if ($this->status === 'completed' || $this->status === 'failed' || $this->status === 'publish_failed') return;
        if ($attempt !== null && $attempt < $this->attempts) return;
        $rank = ['idle' => 0, 'publishing' => 1, 'queued' => 2, 'processing' => 3, 'retrying' => 4];
        if (isset($rank[$this->status], $rank[$status]) && $rank[$status] < $rank[$this->status] && ($attempt === null || $attempt <= $this->attempts)) return;
        if ($attempt !== null) $this->attempts = $attempt;
        $this->status = $status;
        $this->lastError = $error;
        $this->updatedAt = new \DateTimeImmutable();
    }
}
