<?php

namespace app\common\service;

use app\common\model\Notification;

class NotificationService
{
    /**
     * @param array{
     *   type?: string,
     *   link?: string|null,
     *   sender_type?: string,
     *   sender_id?: int|null,
     *   data?: array<string, mixed>|null
     * } $options
     */
    public function sendToUser(
        int $userId,
        string $title,
        string $content,
        array $options = []
    ): Notification {
        return Notification::query()->create([
            'user_id' => $userId,
            'type' => (string)($options['type'] ?? 'system'),
            'title' => $title,
            'content' => $content,
            'link' => (string)($options['link'] ?? ''),
            'sender_type' => (string)($options['sender_type'] ?? 'system'),
            'sender_id' => isset($options['sender_id']) ? (int)$options['sender_id'] : null,
            'is_read' => 0,
            'read_at' => null,
            'data' => $options['data'] ?? null,
        ]);
    }
}
