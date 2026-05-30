<?php

namespace App\Actions;

use App\Repositories\ConversationRepository;
use App\Services\ToolService;
use App\Models\ChatMessage;

class ExecuteToolAction
{
    protected ConversationRepository $repository;
    protected ToolService $toolService;

    public function __construct(ConversationRepository $repository, ToolService $toolService)
    {
        $this->repository = $repository;
        $this->toolService = $toolService;
    }

    /**
     * Executes a tool via ToolService, saves the result in the message history,
     * and returns the output payload.
     */
    public function execute(int $conversationId, string $toolUseId, string $toolName, array $toolInput): array
    {
        // 1. Execute the tool logic
        $result = $this->toolService->execute($toolName, $toolInput);

        // 2. Save tool results in a 'user' role message
        $this->repository->addMessage($conversationId, 'user', null, [
            'tool_results' => [
                [
                    'tool_use_id' => $toolUseId,
                    'content' => $result
                ]
            ]
        ]);

        return $result;
    }
}
