<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Services\ConversationService;
use App\Services\TaskExtractionService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ChatController extends Controller
{
    public function index()
    {
        $conversation = Conversation::where('user_id', auth()->id())
            ->with(['messages' => function($q) {
                $q->orderBy('created_at', 'asc');
            }])
            ->latest('updated_at')
            ->first();

        return Inertia::render('Chat', [
            'conversation' => $conversation
        ]);
    }

    public function store(Request $request, ConversationService $chatService, TaskExtractionService $extractionService)
    {
        $validated = $request->validate([
            'message' => 'required|string',
            'conversation_id' => 'nullable|exists:conversations,id'
        ]);

        $user = $request->user();
        $conversation = null;

        if (!empty($validated['conversation_id'])) {
            $conversation = Conversation::where('user_id', $user->id)->find($validated['conversation_id']);
        }

        $result = $chatService->handleMessage($user, $conversation, $validated['message']);
        $conversation = $result['conversation'];
        $userMessage = $result['userMessage'];
        $stream = $result['stream'];

        return $stream;
    }
}
