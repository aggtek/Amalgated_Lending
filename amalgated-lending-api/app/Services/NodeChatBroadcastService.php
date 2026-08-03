<?php

namespace App\Services;

use App\Models\ChatMessage;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Pushes staff replies and AI handoff state from Laravel to the Socket.IO chat-server.
 */
class NodeChatBroadcastService
{
    private static function credentials(): ?array
    {
        $url = trim((string) config('services.node_chat.broadcast_url'));
        $secret = (string) config('services.node_chat.broadcast_secret');

        if ($url === '' || $secret === '') {
            return null;
        }

        return ['url' => $url, 'secret' => $secret];
    }

    private static function nodeBaseUrl(string $broadcastUrl): string
    {
        return (string) preg_replace('#/api/internal/chat-broadcast/message/?$#', '', $broadcastUrl);
    }

    private static function postJson(string $url, string $secret, array $payload): void
    {
        try {
            Http::timeout(5)
                ->withHeaders([
                    'X-Chat-Broadcast-Secret' => $secret,
                    'Accept' => 'application/json',
                ])
                ->asJson()
                ->post($url, $payload);
        } catch (\Throwable $e) {
            Log::debug('node_chat.relay_failed', [
                'url' => $url,
                'conversation' => $payload['conversation_id'] ?? null,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Relay staff reply and immediately disable AI on the Node realtime layer.
     */
    public static function relayAdminReply(ChatMessage $message, array $handoff = []): void
    {
        $creds = self::credentials();
        if (! $creds) {
            return;
        }

        $payload = [
            'conversation_id' => $message->session_id,
            'disable_ai' => true,
            'handoff' => true,
            'assigned_to' => $handoff['assigned_to'] ?? null,
            'admin_name' => $message->adminUser?->name ?? $message->sender_name,
            'message' => [
                'id' => $message->id,
                'conversation_id' => $message->session_id,
                'sender' => 'admin',
                'content' => $message->message,
                'created_at' => optional($message->created_at)?->toIso8601String(),
                'admin_name' => $message->adminUser?->name ?? $message->sender_name,
            ],
        ];

        self::postJson($creds['url'], $creds['secret'], $payload);
    }

    /**
     * Sync conversation mode / AI toggle to Node (CRM manual Resume AI or Human-only).
     */
    public static function syncConversationMode(string $sessionId, string $mode, bool $aiEnabled): void
    {
        $creds = self::credentials();
        if (! $creds) {
            return;
        }

        $base = self::nodeBaseUrl($creds['url']);
        if ($base === '') {
            return;
        }

        self::postJson($base.'/api/internal/chat-broadcast/mode', $creds['secret'], [
            'conversation_id' => $sessionId,
            'mode' => $mode,
            'ai_enabled' => $aiEnabled,
        ]);
    }
}
