<?php

namespace App\Actions;

use App\Repositories\ConversationRepository;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use Illuminate\Http\UploadedFile;

class SendMessageAction
{
    protected ConversationRepository $repository;

    public function __construct(ConversationRepository $repository)
    {
        $this->repository = $repository;
    }

    /**
     * Executes the business logic to save a user's message (with optional image)
     * and retrieve/create the target conversation.
     */
    public function execute(?int $conversationId, ?string $content, ?UploadedFile $image = null): array
    {
        // 1. Find or create conversation
        if ($conversationId) {
            $conversation = $this->repository->findWithMessages($conversationId);
        } else {
            $conversation = $this->repository->create();
        }

        // 2. Save image if exists
        $extras = [];
        if ($image && $image->isValid()) {
            $path = $image->store('chat_images', 'public');
            $extras['image_path'] = $path;
        }

        // 3. Save user message
        $userMessage = $this->repository->addMessage(
            $conversation->id,
            'user',
            $content,
            $extras
        );

        // Eager load messages to ensure they are returned in JSON
        $conversation->load('messages');

        return [
            'conversation' => $conversation,
            'message' => $userMessage
        ];
    }
}
