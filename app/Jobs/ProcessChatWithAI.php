<?php

namespace App\Jobs;

use App\Models\User;
use App\Models\ChatMessage;
use App\Events\MessageSent;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ProcessChatWithAI implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public int $userId,
        public string $message
    ) {}

    public function handle()
    {
        try {
            $res = Http::timeout(30)->post(
                'http://127.0.0.1:11434/api/generate',
                [
                    'model' => 'phi3',
                    'prompt' => "Bạn là Luna – lễ tân PetSpa. Trả lời ngắn gọn.\nKhách nói: {$this->message}",
                    'stream' => false
                ]
            );

            $reply = trim($res->json('response') ?? 'Luna chưa nghĩ ra 😅');

            $bot = User::where('role','admin')->first();

            $botMsg = ChatMessage::create([
                'user_id' => $bot?->id ?? 1,
                'receiver_id' => $this->userId,
                'message' => $reply
            ]);

            broadcast(new MessageSent($botMsg));
        } catch (\Throwable $e) {
            Log::error('AI Job error', ['err' => $e->getMessage()]);
        }
    }
}
