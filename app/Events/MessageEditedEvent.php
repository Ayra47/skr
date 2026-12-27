<?php

namespace App\Events;

use App\Models\Message;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageEditedEvent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Message $message,
        public int $recipientId,
        public ?string $encryptedPayload = null,
    ) {}

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel('chat.'.$this->recipientId);
    }

    public function broadcastAs(): string
    {
        return 'chat.message.edited';
    }

    public function broadcastWith(): array
    {
        $encryptedPayload = $this->encryptedPayload ?? $this->message->encrypted_payload;

        return [
            'id' => $this->message->id,
            'conversation_id' => $this->message->conversation_id,
            'encrypted_payload' => $encryptedPayload,
            'content_available' => $encryptedPayload !== null,
            'edited_at' => $this->message->edited_at->toIso8601String(),
        ];
    }
}
