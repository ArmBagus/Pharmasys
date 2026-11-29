<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\NotificationEvent;
use Illuminate\Support\Facades\DB;

class NotificationService
{
    /**
     * Dispatch notifikasi dengan pencegahan duplikat via event_key.
     */
    public function dispatchOnce(array $eventData, array $recipientUserIds, array $payload): ?NotificationEvent
    {
        return DB::transaction(function () use ($eventData, $recipientUserIds, $payload) {
            $exists = NotificationEvent::where('event_key', $eventData['event_key'])->exists();
            if ($exists) {
                return null;
            }

            $event = NotificationEvent::create([
                'event_key'      => $eventData['event_key'],
                'event_type'     => $eventData['event_type'],
                'reference_type' => $eventData['reference_type'] ?? null,
                'reference_id'   => $eventData['reference_id'] ?? null,
                'branch_id'      => $eventData['branch_id'],
            ]);

            foreach (array_unique($recipientUserIds) as $userId) {
                AppNotification::create([
                    'notification_event_id' => $event->id,
                    'branch_id'             => $eventData['branch_id'],
                    'user_id'               => $userId,
                    'notification_type'     => $payload['notification_type'] ?? 'info',
                    'title'                 => $payload['title'],
                    'message'               => $payload['message'],
                    'reference_type'        => $eventData['reference_type'] ?? null,
                    'reference_id'          => $eventData['reference_id'] ?? null,
                    'link_url'              => $payload['link_url'] ?? null,
                    'is_read'               => false,
                ]);
            }

            return $event;
        });
    }
}