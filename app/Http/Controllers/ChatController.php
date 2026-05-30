<?php

namespace App\Http\Controllers;

use App\Actions\ExecuteToolAction;
use App\Actions\SendMessageAction;
use App\Repositories\ConversationRepository;
use App\Services\AnthropicService;
use App\Services\ToolService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ChatController extends Controller
{
    protected ConversationRepository $repository;
    protected SendMessageAction $sendMessageAction;
    protected ExecuteToolAction $executeToolAction;
    protected AnthropicService $anthropicService;
    protected ToolService $toolService;

    public function __construct(
        ConversationRepository $repository,
        SendMessageAction $sendMessageAction,
        ExecuteToolAction $executeToolAction,
        AnthropicService $anthropicService,
        ToolService $toolService
    ) {
        $this->repository = $repository;
        $this->sendMessageAction = $sendMessageAction;
        $this->executeToolAction = $executeToolAction;
        $this->anthropicService = $anthropicService;
        $this->toolService = $toolService;
    }

    /**
     * GET /api/conversations
     */
    public function getConversations(): JsonResponse
    {
        return response()->json($this->repository->all());
    }

    /**
     * GET /api/conversations/{id}
     */
    public function getConversation(int $id): JsonResponse
    {
        return response()->json($this->repository->findWithMessages($id));
    }

    /**
     * POST /api/chat/send
     */
    public function send(Request $request): JsonResponse
    {
        $request->validate([
            'conversation_id' => 'nullable|integer',
            'message' => 'required|string',
        ]);

        $result = $this->sendMessageAction->execute(
            $request->input('conversation_id'),
            $request->input('message')
        );

        return response()->json($result);
    }

    /**
     * POST /api/chat/image
     */
    public function uploadImage(Request $request): JsonResponse
    {
        $request->validate([
            'conversation_id' => 'nullable|integer',
            'prompt' => 'nullable|string',
            'image' => 'required|image|mimes:jpeg,png,jpg|max:5120', // Max 5MB
        ]);

        $result = $this->sendMessageAction->execute(
            $request->input('conversation_id'),
            $request->input('prompt'),
            $request->file('image')
        );

        return response()->json($result);
    }

    /**
     * POST /api/chat/tool
     */
    public function executeTool(Request $request): JsonResponse
    {
        $request->validate([
            'conversation_id' => 'required|integer',
            'tool_use_id' => 'required|string',
            'name' => 'required|string',
            'input' => 'required|array',
        ]);

        $result = $this->executeToolAction->execute(
            $request->input('conversation_id'),
            $request->input('tool_use_id'),
            $request->input('name'),
            $request->input('input')
        );

        return response()->json([
            'result' => $result
        ]);
    }

    /**
     * GET /api/chat/stream
     */
    public function stream(Request $request): StreamedResponse
    {
        $conversationId = (int) $request->query('conversation_id');
        
        if (empty($conversationId)) {
            return new StreamedResponse(function () {
                echo "data: " . json_encode(['type' => 'error', 'content' => 'conversation_id is required']) . "\n\n";
                flush();
            });
        }

        // Disable limit and configure SSE streaming settings
        set_time_limit(0);
        ignore_user_abort(false);

        $response = new StreamedResponse(function () use ($conversationId) {
            $hasMoreTurns = true;
            $accumulatedAssistantText = '';
            $accumulatedToolCalls = [];

            while ($hasMoreTurns) {
                // Check if client disconnected before querying
                if (connection_aborted()) {
                    break;
                }

                $hasMoreTurns = false;

                // Load conversation message history from the repository
                $conversation = $this->repository->findWithMessages($conversationId);
                $messages = $conversation->messages;
                
                // Formats history to Anthropic style
                $formattedMessages = $this->anthropicService->formatMessages($messages);
                $tools = $this->toolService->getToolDefinitions();

                // Call stream generator
                $stream = $this->anthropicService->streamMessages($formattedMessages, $tools);
                $currentToolUse = null;

                foreach ($stream as $event) {
                    if (connection_aborted()) {
                        break 2;
                    }

                    // Check for general API errors
                    if (isset($event['type']) && $event['type'] === 'error') {
                        echo "data: " . json_encode(['type' => 'error', 'content' => $event['message']]) . "\n\n";
                        flush();
                        break 2;
                    }

                    $eventType = $event['type'] ?? '';

                    if ($eventType === 'content_block_start') {
                        $block = $event['content_block'] ?? [];
                        if (($block['type'] ?? '') === 'tool_use') {
                            $currentToolUse = [
                                'id' => $block['id'],
                                'name' => $block['name'],
                                'input_buffer' => ''
                            ];
                        }
                    } elseif ($eventType === 'content_block_delta') {
                        $delta = $event['delta'] ?? [];
                        if (($delta['type'] ?? '') === 'text_delta') {
                            $text = $delta['text'] ?? '';
                            $accumulatedAssistantText .= $text;
                            
                            // Send text token to frontend
                            echo "data: " . json_encode(['type' => 'text', 'content' => $text]) . "\n\n";
                            flush();
                        } elseif (($delta['type'] ?? '') === 'input_json_delta') {
                            $partialJson = $delta['partial_json'] ?? '';
                            if ($currentToolUse) {
                                $currentToolUse['input_buffer'] .= $partialJson;
                            }
                        }
                    } elseif ($eventType === 'content_block_stop') {
                        if ($currentToolUse) {
                            $toolUseId = $currentToolUse['id'];
                            $toolName = $currentToolUse['name'];
                            $toolInput = json_decode($currentToolUse['input_buffer'], true) ?? [];

                            $accumulatedToolCalls[] = [
                                'id' => $toolUseId,
                                'name' => $toolName,
                                'input' => $toolInput
                            ];

                            // Notify frontend that tool has been requested by Claude
                            echo "data: " . json_encode([
                                'type' => 'tool_requested',
                                'name' => $toolName,
                                'input' => $toolInput
                            ]) . "\n\n";
                            flush();

                            $currentToolUse = null;
                        }
                    } elseif ($eventType === 'message_delta') {
                        $stopReason = $event['delta']['stop_reason'] ?? '';
                        if ($stopReason === 'tool_use') {
                            $hasMoreTurns = true;
                        }
                    }
                }

                // Turn completed, save assistant's responses (both text and tool calls) to database
                if ($accumulatedAssistantText !== '' || !empty($accumulatedToolCalls)) {
                    $this->repository->addMessage($conversationId, 'assistant', $accumulatedAssistantText ?: null, [
                        'tool_calls' => !empty($accumulatedToolCalls) ? $accumulatedToolCalls : null
                    ]);

                    $accumulatedAssistantText = '';
                }

                // If a tool call was requested, execute it internally and continue the conversation loop
                if ($hasMoreTurns && !empty($accumulatedToolCalls)) {
                    foreach ($accumulatedToolCalls as $tc) {
                        if (connection_aborted()) {
                            break 2;
                        }

                        // Run tool and save results to DB as user message
                        $result = $this->executeToolAction->execute($conversationId, $tc['id'], $tc['name'], $tc['input']);

                        // Notify client of execution details
                        echo "data: " . json_encode([
                            'type' => 'tool_executed',
                            'name' => $tc['name'],
                            'result' => $result
                        ]) . "\n\n";
                        flush();
                    }

                    // Reset tool calls list for the next model turn
                    $accumulatedToolCalls = [];
                }
            }

            // Stream complete
            echo "data: " . json_encode(['type' => 'done']) . "\n\n";
            flush();
        });

        // Set response headers for Server-Sent Events
        $response->headers->set('Content-Type', 'text/event-stream');
        $response->headers->set('Cache-Control', 'no-cache, must-revalidate');
        $response->headers->set('Connection', 'keep-alive');
        $response->headers->set('X-Accel-Buffering', 'no'); // Disable buffering on Nginx

        return $response;
    }
}
