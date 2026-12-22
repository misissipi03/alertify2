<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ChatMessage;
use App\Models\Account;
use Illuminate\Support\Facades\Auth;

class ChatController extends Controller
{
    // ============= WEB ROUTES (EXISTING METHODS) =============

    public function index()
    {
        // Get messages for the current user
        $messages = ChatMessage::where('user_id', Auth::id())
            ->orderBy('created_at', 'asc')
            ->get();

        ChatMessage::where('user_id', Auth::id())
            ->where('sender_type', 'admin')
            ->where('read', false)
            ->update(['read' => true]);

        return view('user_chat', compact('messages'));
    }

    public function sendMessage(Request $request)
    {
        $request->validate([
            'message' => 'required|string|max:500',
        ]);

        $message = new ChatMessage();
        $message->user_id = Auth::id();
        $message->message = $request->message;
        $message->sender_type = 'user';
        $message->read = false;
        $message->save();

        return response()->json(['success' => true]);
    }

    /**
     * The user's conversation. Pass ?after_id to get only newer messages.
     */
    public function getMessages(Request $request)
    {
        $messages = ChatMessage::where('user_id', Auth::id())
            ->where('id', '>', $request->integer('after_id'))
            ->orderBy('id')
            ->get();

        ChatMessage::whereKey($messages->where('sender_type', 'admin')->modelKeys())
            ->update(['read' => true]);

        return response()->json(['messages' => $messages]);
    }

    public function adminChat()
    {
        // Get all users with chat messages
        $users = ChatMessage::select('user_id')
            ->distinct()
            ->with('user')
            ->get()
            ->pluck('user');

        // Get selected user's messages if any
        $selectedUserId = request('user_id');
        $messages = [];

        if ($selectedUserId) {
            $messages = ChatMessage::where('user_id', $selectedUserId)
                ->orderBy('created_at', 'asc')
                ->get();
        }

        return view('admin_chat', compact('users', 'messages', 'selectedUserId'));
    }

    // ============= REST API METHODS =============

    /**
     * Get all chat messages for authenticated user
     * GET /api/chat/messages
     */
    public function apiIndex(Request $request)
    {
        try {
            $query = ChatMessage::where('user_id', Auth::id());

            // Apply filters
            if ($request->has('sender_type')) {
                $query->where('sender_type', $request->sender_type);
            }

            if ($request->has('read')) {
                $query->where('read', $request->boolean('read'));
            }

            if ($request->has('date_from')) {
                $query->whereDate('created_at', '>=', $request->date_from);
            }

            if ($request->has('date_to')) {
                $query->whereDate('created_at', '<=', $request->date_to);
            }

            // Pagination
            $perPage = $request->get('per_page', 50);
            $messages = $query->orderBy('created_at', 'asc')->paginate($perPage);

            return response()->json([
                'success' => true,
                'data' => $messages->items(),
                'pagination' => [
                    'current_page' => $messages->currentPage(),
                    'last_page' => $messages->lastPage(),
                    'per_page' => $messages->perPage(),
                    'total' => $messages->total(),
                ],
                'message' => 'Chat messages retrieved successfully'
            ], 200);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve chat messages'
            ], 500);
        }
    }

    /**
     * Send a new chat message
     * POST /api/chat/messages
     */
    public function apiStore(Request $request)
    {
        try {
            $request->validate([
                'message' => 'required|string|max:500',
                'recipient_id' => 'sometimes|exists:accounts,id', // For admin to user messages
            ]);

            $messageData = [
                'user_id' => Auth::id(),
                'message' => $request->message,
                'sender_type' => 'user',
                'read' => false,
            ];

            // If recipient_id is provided and user is admin, allow sending to specific user
            if ($request->has('recipient_id') && $this->isAdmin()) {
                $messageData['user_id'] = $request->recipient_id;
                $messageData['sender_type'] = 'admin';
            }

            $message = ChatMessage::create($messageData);

            return response()->json([
                'success' => true,
                'data' => $message,
                'message' => 'Message sent successfully'
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Failed to send message'
            ], 500);
        }
    }

    /**
     * Get specific chat message
     * GET /api/chat/messages/{id}
     */
    public function apiShow($id)
    {
        try {
            $message = ChatMessage::where('id', $id)
                ->where('user_id', Auth::id())
                ->first();

            if (!$message) {
                return response()->json([
                    'success' => false,
                    'message' => 'Message not found'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $message,
                'message' => 'Message retrieved successfully'
            ], 200);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve message'
            ], 500);
        }
    }

    /**
     * Update chat message (mark as read, edit message)
     * PUT /api/chat/messages/{id}
     */
    public function apiUpdate(Request $request, $id)
    {
        try {
            $message = ChatMessage::where('id', $id)
                ->where('user_id', Auth::id())
                ->first();

            if (!$message) {
                return response()->json([
                    'success' => false,
                    'message' => 'Message not found'
                ], 404);
            }

            $request->validate([
                'read' => 'sometimes|boolean',
                'message' => 'sometimes|string|max:500',
            ]);

            // Only allow editing own messages within 5 minutes of sending
            if ($request->has('message')) {
                if ($message->sender_type !== 'user' || $message->created_at->diffInMinutes(now()) > 5) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Message cannot be edited'
                    ], 403);
                }
            }

            $message->update($request->only(['read', 'message']));

            return response()->json([
                'success' => true,
                'data' => $message->fresh(),
                'message' => 'Message updated successfully'
            ], 200);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Failed to update message'
            ], 500);
        }
    }

    /**
     * Delete chat message
     * DELETE /api/chat/messages/{id}
     */
    public function apiDestroy($id)
    {
        try {
            $message = ChatMessage::where('id', $id)
                ->where('user_id', Auth::id())
                ->where('sender_type', 'user') // Only allow users to delete their own messages
                ->first();

            if (!$message) {
                return response()->json([
                    'success' => false,
                    'message' => 'Message not found or cannot be deleted'
                ], 404);
            }

            $message->delete();

            return response()->json([
                'success' => true,
                'message' => 'Message deleted successfully'
            ], 200);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Failed to delete message'
            ], 500);
        }
    }

    /**
     * Get unread messages for authenticated user
     * GET /api/chat/messages/unread
     */
    public function apiGetUnreadMessages()
    {
        try {
            $messages = ChatMessage::where('user_id', Auth::id())
                ->where('sender_type', 'admin')
                ->where('read', false)
                ->orderBy('created_at', 'asc')
                ->get();

            return response()->json([
                'success' => true,
                'data' => $messages,
                'count' => $messages->count(),
                'message' => 'Unread messages retrieved successfully'
            ], 200);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve unread messages'
            ], 500);
        }
    }

    /**
     * Mark messages as read
     * POST /api/chat/messages/mark-read
     */
    public function apiMarkAsRead(Request $request)
    {
        try {
            $request->validate([
                'message_ids' => 'sometimes|array',
                'message_ids.*' => 'integer|exists:chat_messages,id',
                'mark_all' => 'sometimes|boolean'
            ]);

            $query = ChatMessage::where('user_id', Auth::id())
                ->where('read', false);

            if ($request->has('message_ids')) {
                $query->whereIn('id', $request->message_ids);
            } elseif ($request->mark_all) {
                // Mark all unread messages as read
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Either message_ids or mark_all parameter is required'
                ], 422);
            }

            $updatedCount = $query->update(['read' => true]);

            return response()->json([
                'success' => true,
                'updated_count' => $updatedCount,
                'message' => 'Messages marked as read successfully'
            ], 200);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Failed to mark messages as read'
            ], 500);
        }
    }

    /**
     * Get chat statistics for authenticated user
     * GET /api/chat/stats
     */
    public function apiGetStats()
    {
        try {
            $userId = Auth::id();

            $totalMessages = ChatMessage::where('user_id', $userId)->count();
            $unreadMessages = ChatMessage::where('user_id', $userId)
                ->where('read', false)
                ->count();
            $sentMessages = ChatMessage::where('user_id', $userId)
                ->where('sender_type', 'user')
                ->count();
            $receivedMessages = ChatMessage::where('user_id', $userId)
                ->where('sender_type', 'admin')
                ->count();

            $lastMessage = ChatMessage::where('user_id', $userId)
                ->orderBy('created_at', 'desc')
                ->first();

            return response()->json([
                'success' => true,
                'data' => [
                    'total_messages' => $totalMessages,
                    'unread_messages' => $unreadMessages,
                    'sent_messages' => $sentMessages,
                    'received_messages' => $receivedMessages,
                    'last_message_at' => $lastMessage ? $lastMessage->created_at : null,
                ],
                'message' => 'Chat statistics retrieved successfully'
            ], 200);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve chat statistics'
            ], 500);
        }
    }

    /**
     * Get chat conversations (Admin only)
     * GET /api/chat/conversations
     */
    public function apiGetConversations(Request $request)
    {
        try {
            if (!$this->isAdmin()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized. Admin access required.'
                ], 403);
            }

            // Get all users with their latest message
            $conversations = ChatMessage::selectRaw('
                user_id,
                MAX(created_at) as last_message_at,
                COUNT(*) as total_messages,
                SUM(CASE WHEN read = 0 AND sender_type = "user" THEN 1 ELSE 0 END) as unread_count
            ')
                ->with(['user:id,name,email'])
                ->groupBy('user_id')
                ->orderBy('last_message_at', 'desc')
                ->get();

            return response()->json([
                'success' => true,
                'data' => $conversations,
                'count' => $conversations->count(),
                'message' => 'Conversations retrieved successfully'
            ], 200);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve conversations'
            ], 500);
        }
    }

    /**
     * Get conversation with specific user (Admin only)
     * GET /api/chat/conversations/{userId}
     */
    public function apiGetConversation($userId)
    {
        try {
            if (!$this->isAdmin()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized. Admin access required.'
                ], 403);
            }

            $messages = ChatMessage::where('user_id', $userId)
                ->with(['user:id,name,email'])
                ->orderBy('created_at', 'asc')
                ->get();

            return response()->json([
                'success' => true,
                'data' => $messages,
                'count' => $messages->count(),
                'message' => 'Conversation retrieved successfully'
            ], 200);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve conversation'
            ], 500);
        }
    }

    /**
     * Search chat messages
     * GET /api/chat/search
     */
    public function apiSearch(Request $request)
    {
        try {
            $request->validate([
                'query' => 'required|string|min:2|max:255',
            ]);

            $searchQuery = $request->get('query');

            $messages = ChatMessage::where('user_id', Auth::id())
                ->where('message', 'LIKE', "%{$searchQuery}%")
                ->orderBy('created_at', 'desc')
                ->paginate(20);

            return response()->json([
                'success' => true,
                'data' => $messages->items(),
                'pagination' => [
                    'current_page' => $messages->currentPage(),
                    'last_page' => $messages->lastPage(),
                    'per_page' => $messages->perPage(),
                    'total' => $messages->total(),
                ],
                'search_query' => $searchQuery,
                'message' => 'Search completed successfully'
            ], 200);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Search failed'
            ], 500);
        }
    }

    /**
     * Helper function to check if user is admin
     */
    private function isAdmin()
    {
        return (bool) Auth::user()?->isAdmin();
    }
}
