<?php

namespace App\Http\Controllers;

use App\Models\Agent;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ChatController extends Controller
{
    /**
     * Show chat users for tenants (list of agents).
     */
    public function index()
    {
        // List all agents except the logged-in user (tenant)
        $agents = Agent::where('agent_id', '!=', Auth::id())->paginate(8);
        return view('chat.index', compact('agents'));
    }

    /**
     * Show chat users for agents (list of tenants/users).
     */
    public function agentIndex()
    {
        // List all users except the logged-in agent
        $users = User::where('user_id', '!=', Auth::id())->get();
        return view('chat.agent', compact('users'));
    }

    /**
     * Show the chat with a specific user.
     */
    public function show($userId)
    {
        // Get messages between authenticated user and the selected user
        $messages = Message::where(function ($q) use ($userId) {
            $q->where('sender_id', Auth::id())
              ->where('receiver_id', $userId);
        })->orWhere(function ($q) use ($userId) {
            $q->where('sender_id', $userId)
              ->where('receiver_id', Auth::id());
        })->orderBy('created_at', 'asc')->get();

        $receiver = User::findOrFail($userId);

        return view('chat.show', compact('messages', 'receiver'));
    }

    /**
     * Store a new message.
     */
    public function store(Request $request, $receiverId)
    {
        $request->validate([
            'message' => 'required|string|max:1000',
        ]);

        $message = Message::create([
            'sender_id' => Auth::id(),
            'receiver_id' => $receiverId,
            'message' => $request->message,
        ]);

        // Broadcast the message to others (optional if using Pusher)
        broadcast(new \App\Events\MessageSent($message))->toOthers();

        return redirect()->back();
    }
}
