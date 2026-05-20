<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\UserNotification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $status = strtolower(trim((string) $request->input('status', '')));
        $perPage = max(1, min((int) $request->input('per_page', 20), 100));

        $query = UserNotification::where('user_id', $user->id)
            ->orderByDesc('created_at');

        if ($status === 'unread') {
            $query->where('is_read', false);
        } elseif ($status === 'read') {
            $query->where('is_read', true);
        }

        $notifications = $query->paginate($perPage)->withQueryString();

        $unreadCount = UserNotification::where('user_id', $user->id)
            ->where('is_read', false)
            ->count();

        return response()->json([
            'unread_count' => $unreadCount,
            'notifications' => $notifications,
        ]);
    }

    public function markRead(Request $request)
    {
        $user = $request->user();
        $id = $request->input('id');
        $scope = strtolower(trim((string) $request->input('scope', '')));

        if ($id !== null) {
            $notification = UserNotification::where('user_id', $user->id)
                ->find((int) $id);

            if (!$notification) {
                return response()->json(['message' => 'Notification not found.'], 404);
            }

            $notification->markAsRead();

            return response()->json([
                'message' => 'Notification marked as read.',
                'notification' => $notification,
            ]);
        }

        if ($scope === 'all') {
            UserNotification::where('user_id', $user->id)
                ->where('is_read', false)
                ->update(['is_read' => true, 'read_at' => now()]);

            return response()->json(['message' => 'All notifications marked as read.']);
        }

        return response()->json(
            ['message' => 'Provide id or scope=all.'],
            422
        );
    }

    public function destroy(Request $request)
    {
        $user = $request->user();
        $id = $request->input('id');
        $scope = strtolower(trim((string) $request->input('scope', '')));

        if ($id !== null) {
            $notification = UserNotification::where('user_id', $user->id)
                ->find((int) $id);

            if (!$notification) {
                return response()->json(['message' => 'Notification not found.'], 404);
            }

            $notification->delete();

            return response()->json(['message' => 'Notification deleted.']);
        }

        if ($scope === 'all') {
            UserNotification::where('user_id', $user->id)->delete();

            return response()->json(['message' => 'All notifications deleted.']);
        }

        return response()->json(
            ['message' => 'Provide id or scope=all.'],
            422
        );
    }
}
