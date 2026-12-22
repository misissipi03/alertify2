<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Report;
use App\Models\ChatMessage;
use App\Models\Account;
use App\Support\Disasters;

class AdminController extends Controller
{
    /**
     * Show the admin dashboard
     */
    public function index()
    {
        // Get unread message count
        $unreadMessagesCount = ChatMessage::where('sender_type', 'user')
            ->where('read', false)
            ->count();
        
        // Get recent messages (5 most recent messages)
        $recentMessages = ChatMessage::where('sender_type', 'user')
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->with('user')
            ->get();
        
        // Get reports data
        $totalReports = Report::count();
        $completedReports = Report::where('status', 'done')->count();
        $reports = Report::where('status', '!=', 'done')
            ->orderBySeverity()
            ->latest()
            ->get();
        $completed = Report::where('status', 'done')->latest('updated_at')->limit(10)->get();
        
        return view('admin', compact(
            'totalReports', 
            'completedReports', 
            'reports', 
            'completed', 
            'unreadMessagesCount', 
            'recentMessages'
        ));
    }

    /**
     * Mark a report as done
     */
    public function markAsDone($id)
    {
        $report = Report::findOrFail($id);
        $report->status = 'done';
        $report->save();

        return redirect()->back()->with('success', 'Report marked as done.');
    }

    /**
     * Revert a report to pending status
     */
    public function revertToPending($id)
    {
        $report = Report::findOrFail($id);
        $report->status = 'pending';
        $report->save();

        return redirect()->back()->with('success', 'Report reverted to pending.');
    }

    /**
     * Delete a report
     */
    public function deleteReport($id)
    {
        Report::findOrFail($id)->delete();
        return redirect()->back()->with('success', 'Report deleted successfully.');
    }

    /**
     * Show analytics dashboard
     */
    public function showAnalytics()
    {
        $active = Report::where('status', '!=', 'done');
        $activeBySeverity = (clone $active)->selectRaw('severity, count(*) as count')->groupBy('severity')->pluck('count', 'severity');

        $top = fn (string $column) => Report::selectRaw("$column, count(*) as count")
            ->groupBy($column)
            ->orderByDesc('count')
            ->limit(5)
            ->pluck('count', $column);

        return view('analytics', [
            'totalReports' => Report::count(),
            'pendingReports' => (clone $active)->count(),
            'completedReports' => Report::where('status', 'done')->count(),
            'unreadMessagesCount' => ChatMessage::where('sender_type', 'user')->where('read', false)->count(),
            'reports' => Report::all(['id', 'latitude', 'longitude', 'disaster_type', 'severity', 'location', 'state', 'date', 'time', 'description', 'status']),
            // Grouped here rather than in SQL, where date formatting differs per database.
            'months' => Report::pluck('date')
                ->countBy(fn ($date) => substr($date, 0, 7))
                ->sortKeys()
                ->take(-12),
            'byType' => $top('disaster_type')->mapWithKeys(fn ($count, $type) => [Disasters::type($type)['label'] => $count]),
            'bySeverity' => collect(Disasters::severities())->map(fn ($severity, $key) => $activeBySeverity[$key] ?? 0),
            'topStates' => $top('state'),
            'topLocations' => $top('location'),
        ]);
    }

    /**
     * Show admin chat interface
     */
    public function adminChat(Request $request)
    {
        // Get selected user's messages if any
        $selectedUserId = $request->query('user_id');
        $selectedUser = null;
        $messages = collect();
        
        if ($selectedUserId) {
            $selectedUser = Account::find($selectedUserId);
            
            // Get all messages for this user
            $messages = ChatMessage::where('user_id', $selectedUserId)
                ->orderBy('created_at', 'asc')
                ->get();
                
            // Mark unread user messages as read
            ChatMessage::where('user_id', $selectedUserId)
                ->where('sender_type', 'user')
                ->where('read', false)
                ->update(['read' => true]);
        }
        
        // Everyone with a conversation, most recently active first
        $chatUsers = Account::has('chatMessages')
            ->withCount(['chatMessages as unread_count' => fn ($query) => $query
                ->where('sender_type', 'user')
                ->where('read', false)])
            ->withMax('chatMessages', 'created_at')
            ->orderByDesc('chat_messages_max_created_at')
            ->get();

        $unreadMessagesCount = $chatUsers->sum('unread_count');

        return view('admin_chat', compact(
            'chatUsers', 
            'messages', 
            'selectedUser',
            'unreadMessagesCount'
        ));
    }

    /**
     * Send a message from admin to user
     */
    public function sendAdminMessage(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:accounts,id',
            'message' => 'required|string|max:500',
        ]);
        
        $message = new ChatMessage();
        $message->user_id = $request->user_id;
        $message->message = $request->message;
        $message->sender_type = 'admin';
        $message->read = false;
        $message->save();
        
        return response()->json(['success' => true]);
    }

    /**
     * Check for new unread messages (AJAX)
     */
    public function checkNewMessages()
    {
        $unreadCount = ChatMessage::where('sender_type', 'user')
            ->where('read', false)
            ->count();
            
        return response()->json(['unreadCount' => $unreadCount]);
    }

    /**
     * Messages in a conversation newer than ?after_id (AJAX polling)
     */
    public function getUserMessages(Request $request, $userId)
    {
        $messages = ChatMessage::where('user_id', $userId)
            ->where('id', '>', $request->integer('after_id'))
            ->orderBy('id')
            ->get();

        ChatMessage::whereKey($messages->where('sender_type', 'user')->modelKeys())
            ->update(['read' => true]);

        return response()->json(['messages' => $messages]);
    }
}
