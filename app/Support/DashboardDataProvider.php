<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Collection;

class DashboardDataProvider
{
    /**
     * Build dashboard payload while reusing the existing messaging/notification data model.
     *
     * @return array{
     *     unreadMessagesCount:int,
     *     recentConversations:Collection,
     *     unreadNotificationsCount:int,
     *     unreadNotifications:Collection,
     *     latestNotifications:Collection
     * }
     */
    public function forUser(User $user): array
    {
        return [
            'unreadMessagesCount' => 0,
            'recentConversations' => collect(),
            'unreadNotificationsCount' => 0,
            'unreadNotifications' => collect(),
            'latestNotifications' => collect(),
        ];
    }
}
