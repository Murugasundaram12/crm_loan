<?php

namespace App\Traits;

use App\Models\User;
use App\Services\FirebaseNotificationService;
use Illuminate\Support\Facades\Log;

trait SendsPushNotifications
{
    /**
     * Send FCM Push Notification safely if user has registered fcmtoken.
     *
     * @param User $user
     * @param string $title
     * @param string $message
     * @param array $data
     * @return void
     */
    protected function sendPushNotification(User $user, string $title, string $message, array $data = []): void
    {
        if (!empty($user->fcmtoken)) {
            try {
                $fcm = app(FirebaseNotificationService::class);
                $result = $fcm->sendNotification($user->fcmtoken, $title, $message, $data);

                // Clear stale/unregistered token so future sends don't keep failing
                if (empty($result['success']) && ($result['status'] ?? null) === 404) {
                    $user->forceFill(['fcmtoken' => null])->save();
                }
            } catch (\Throwable $e) {
                Log::warning(static::class . ': FCM push delivery error: ' . $e->getMessage());
            }
        }
    }
}
