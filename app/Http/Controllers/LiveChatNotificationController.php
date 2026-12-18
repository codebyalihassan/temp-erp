<?php

namespace App\Http\Controllers;

use App\Models\LiveChatNotification;
use App\Services\LiveChat\LiveChatTakeoverService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class LiveChatNotificationController extends Controller
{
    protected $takeoverService;

    public function __construct(LiveChatTakeoverService $takeoverService)
    {
        $this->takeoverService = $takeoverService;
    }

    /**
     * Pending live chat notifications for the logged-in user.
     */
    public function pending()
    {
        $notifications = LiveChatNotification::forUser(Auth::id())
            ->where('status', 'pending')
            ->orderBy('created_at', 'asc')
            ->get();

        return response()->json(['success' => true, 'notifications' => $notifications]);
    }

    /**
     * Acknowledge a live chat notification.
     */
    public function acknowledge(Request $request, $id)
    {
        $notification = LiveChatNotification::forUser(Auth::id())->findOrFail($id);

        if ($notification->status === 'completed') {
            return response()->json(['success' => false, 'message' => 'This chat has already been completed.'], 422);
        }

        $notification->update([
            'status' => 'acknowledged',
            'acknowledged_at' => now(),
        ]);

        return response()->json(['success' => true, 'message' => 'Chat acknowledged.', 'notification' => $notification]);
    }

    /**
     * Mark a live chat notification as completed.
     */
    public function complete(Request $request, $id)
    {
        $notification = LiveChatNotification::forUser(Auth::id())->findOrFail($id);

        if ($notification->status === 'completed') {
            return response()->json(['success' => false, 'message' => 'This chat has already been completed.'], 422);
        }

        $notification->update([
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        return response()->json(['success' => true, 'message' => 'Chat marked as completed.']);
    }

    /**
     * Incoming webhook from website backend — creates record + sends FCM.
     */
    public function incoming(Request $request)
    {
        Log::info('[LiveChat] Incoming webhook', $request->all());

        $validator = Validator::make($request->all(), [
            'chat_id' => 'required|string',
            'assigned_user_id' => 'required|integer|exists:users,id',
            'chat_url' => 'required|url',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()], 422);
        }

        $existing = LiveChatNotification::where('chat_id', $request->chat_id)
            ->whereIn('status', ['pending', 'acknowledged'])
            ->first();

        if ($existing) {
            return response()->json(['success' => false, 'message' => 'Notification already exists for this chat.'], 409);
        }

        $notification = $this->takeoverService->createAndNotify([
            'chat_id' => $request->chat_id,
            'assigned_user_id' => $request->assigned_user_id,
            'customer_name' => $request->customer_name,
            'customer_email' => $request->customer_email,
            'customer_phone' => $request->customer_phone,
            'message_preview' => $request->message_preview,
            'reference_id' => $request->reference_id,
            'chat_url' => $request->chat_url,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Notification created and FCM sent.',
            'notification' => $notification,
        ], 201);
    }
}
