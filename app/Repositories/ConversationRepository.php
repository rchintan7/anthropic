<?php

namespace App\Repositories;

use App\Models\ChatConversation;
use App\Models\ChatMessage;

class ConversationRepository
{
    /**
     * Get all conversations ordered by last update.
     */
    public function all()
    {
        return ChatConversation::orderBy('updated_at', 'desc')->get();
    }

    /**
     * Find a conversation with its messages.
     */
    public function findWithMessages(int $id): ChatConversation
    {
        return ChatConversation::with('messages')->findOrFail($id);
    }

    /**
     * Create a new conversation.
     */
    public function create(?string $title = null): ChatConversation
    {
        return ChatConversation::create([
            'title' => $title ?? 'New Chat'
        ]);
    }

    /**
     * Add a message to a conversation.
     */
    public function addMessage(int $conversationId, string $role, ?string $content, array $extras = []): ChatMessage
    {
        $data = array_merge([
            'conversation_id' => $conversationId,
            'role' => $role,
            'content' => $content
        ], $extras);

        $message = ChatMessage::create($data);

        // Touch conversation timestamps
        $conversation = ChatConversation::find($conversationId);
        if ($conversation) {
            $conversation->touch();
            // Auto-update title if it's currently default 'New Chat'
            if ($conversation->title === 'New Chat' && $role === 'user' && !empty($content)) {
                $conversation->title = substr($content, 0, 40) . (strlen($content) > 40 ? '...' : '');
                $conversation->save();
            }
        }

        return $message;
    }
}
