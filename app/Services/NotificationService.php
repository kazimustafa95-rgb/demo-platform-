<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Support\Collection;
use Throwable;

class NotificationService
{
    public function __construct(private readonly FirebaseMessagingService $firebase) {}

    /**
     * Store a notification in the DB and fire a push to the user's registered devices.
     *
     * @param  string  $preferenceKey  Push notification preference that must be enabled
     *                                  (e.g. 'bill_updates', 'proposal_activity').
     */
    public function send(
        User $user,
        string $title,
        string $message,
        string $type,
        array $data = [],
        string $preferenceKey = 'bill_updates'
    ): UserNotification {
        $notification = UserNotification::create([
            'user_id' => $user->id,
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'data' => $data ?: null,
        ]);

        $this->dispatchPush($user, $title, $message, $data, $preferenceKey);

        return $notification;
    }

    /**
     * Broadcast the same notification to a collection of users.
     * Suitable for broadcasting new bills or district-wide events.
     */
    public function sendToMany(
        Collection $users,
        string $title,
        string $message,
        string $type,
        array $data = [],
        string $preferenceKey = 'bill_updates'
    ): void {
        foreach ($users as $user) {
            $this->send($user, $title, $message, $type, $data, $preferenceKey);
        }
    }

    private function dispatchPush(
        User $user,
        string $title,
        string $message,
        array $data,
        string $preferenceKey
    ): void {
        $preferences = $user->normalizedPushNotificationPreferences();

        if (!($preferences[$preferenceKey] ?? false)) {
            return;
        }

        $devices = $user->notificationDevices()
            ->where('notifications_enabled', true)
            ->get();

        foreach ($devices as $device) {
            try {
                $this->firebase->sendToDevice($device->device_token, $title, $message, $data);
            } catch (Throwable $e) {
                report($e);
            }
        }
    }
}
