<?php
namespace App\Message;

final readonly class SendMailMessage
{
    public function __construct(public string $taskId, public string $roundId) {}
}
