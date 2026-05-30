<?php

namespace App\Services;

use App\Models\ChatMessage;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Generator;
use Throwable;

class AnthropicService
{
    protected string $model = 'claude-sonnet-4-6';

    /**
     * Format a collection of database ChatMessage records into the Anthropic Messages API format.
     */
    public function formatMessages(iterable $messages): array
    {
        $formatted = [];

        foreach ($messages as $message) {
            $role = $message->role;
            $content = [];

            // 1. Check if user returned tool results
            if ($role === 'user' && !empty($message->tool_results)) {
                foreach ($message->tool_results as $tr) {
                    $content[] = [
                        'type' => 'tool_result',
                        'tool_use_id' => $tr['tool_use_id'],
                        'content' => is_string($tr['content']) ? $tr['content'] : json_encode($tr['content']),
                    ];
                }
            }
            // 2. Check if user sent an image
            elseif ($role === 'user' && !empty($message->image_path)) {
                $fullPath = storage_path('app/public/' . $message->image_path);
                if (file_exists($fullPath)) {
                    $mimeType = mime_content_type($fullPath);
                    $imgData = base64_encode(file_get_contents($fullPath));
                    
                    $content[] = [
                        'type' => 'image',
                        'source' => [
                            'type' => 'base64',
                            'media_type' => $mimeType,
                            'data' => $imgData,
                        ],
                    ];
                }
                
                if (!empty($message->content)) {
                    $content[] = [
                        'type' => 'text',
                        'text' => $message->content,
                    ];
                }
            }
            // 3. Check if assistant requested tool calls
            elseif ($role === 'assistant' && !empty($message->tool_calls)) {
                if (!empty($message->content)) {
                    $content[] = [
                        'type' => 'text',
                        'text' => $message->content,
                    ];
                }
                foreach ($message->tool_calls as $tc) {
                    $content[] = [
                        'type' => 'tool_use',
                        'id' => $tc['id'],
                        'name' => $tc['name'],
                        'input' => $tc['input'],
                    ];
                }
            }
            // 4. Standard text message
            else {
                if (!empty($message->content)) {
                    $content[] = [
                        'type' => 'text',
                        'text' => $message->content,
                    ];
                }
            }

            if (!empty($content)) {
                $formatted[] = [
                    'role' => $role,
                    'content' => $content,
                ];
            }
        }

        return $formatted;
    }

    /**
     * Streams messages from the Anthropic API. Automatically falls back to Mock Mode if billing fails.
     */
    public function streamMessages(array $formattedMessages, array $tools = []): Generator
    {
        $apiKey = config('services.anthropic.key') ?? env('ANTHROPIC_API_KEY');
        
        // If API key is not configured, run in Mock Mode
        if (empty($apiKey) || str_starts_with($apiKey, 'mock') || str_starts_with($apiKey, 'your_')) {
            yield [
                'type' => 'content_block_delta',
                'index' => 0,
                'delta' => [
                    'type' => 'text_delta',
                    'text' => "*[Notice: Running in Mock Fallback Mode - No Anthropic API Key Configured]*\n\n"
                ]
            ];
            yield from $this->streamMockMessages($formattedMessages);
            return;
        }

        $client = new Client();
        
        $payload = [
            'model' => $this->model,
            'max_tokens' => 4096,
            'messages' => $formattedMessages,
            'stream' => true,
        ];

        if (!empty($tools)) {
            $payload['tools'] = $tools;
        }

        try {
            $response = $client->post('https://api.anthropic.com/v1/messages', [
                'headers' => [
                    'x-api-key' => $apiKey,
                    'anthropic-version' => '2023-06-01',
                    'content-type' => 'application/json',
                ],
                'json' => $payload,
                'stream' => true,
            ]);

            $body = $response->getBody();
            $buffer = '';

            while (!$body->eof()) {
                if (connection_aborted()) {
                    break;
                }

                $chunk = $body->read(1024);
                $buffer .= $chunk;

                while (($pos = strpos($buffer, "\n")) !== false) {
                    $line = substr($buffer, 0, $pos);
                    $buffer = substr($buffer, $pos + 1);
                    $line = trim($line);

                    if (empty($line)) {
                        continue;
                    }

                    if (str_starts_with($line, 'data:')) {
                        $jsonData = trim(substr($line, 5));
                        if ($jsonData === '[DONE]') {
                            continue;
                        }

                        $data = json_decode($jsonData, true);
                        if ($data) {
                            yield $data;
                        }
                    }
                }
            }

            if (trim($buffer) !== '') {
                $line = trim($buffer);
                if (str_starts_with($line, 'data:')) {
                    $jsonData = trim(substr($line, 5));
                    $data = json_decode($jsonData, true);
                    if ($data) {
                        yield $data;
                    }
                }
            }

        } catch (RequestException $e) {
            $responseBody = $e->hasResponse() ? $e->getResponse()->getBody()->getContents() : '';
            $isBillingError = str_contains($responseBody, 'credit balance') || str_contains($responseBody, 'billing');
            
            // If billing error occurs, intercept and stream in Mock Mode
            if ($isBillingError) {
                yield [
                    'type' => 'content_block_delta',
                    'index' => 0,
                    'delta' => [
                        'type' => 'text_delta',
                        'text' => "*[Notice: Running in Mock Fallback Mode - Anthropic Account Credit Balance Too Low]*\n\n"
                    ]
                ];
                yield from $this->streamMockMessages($formattedMessages);
                return;
            }

            $errorMsg = 'Anthropic Request Failed: ' . $e->getMessage() . ($responseBody ? ' - ' . $responseBody : '');
            yield [
                'type' => 'error',
                'message' => $errorMsg,
            ];
        } catch (Throwable $e) {
            yield [
                'type' => 'error',
                'message' => 'An error occurred: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Simulated Claude generator for Mock Fallback Mode.
     */
    protected function streamMockMessages(array $messages): Generator
    {
        $latestUserMessage = null;
        $hasImage = false;
        $hasToolResult = false;
        $toolResultData = null;

        // Traverse backwards to find the user's input block
        for ($i = count($messages) - 1; $i >= 0; $i--) {
            if ($messages[$i]['role'] === 'user') {
                $latestUserMessage = $messages[$i];
                if (is_array($messages[$i]['content'])) {
                    foreach ($messages[$i]['content'] as $block) {
                        if ($block['type'] === 'image') {
                            $hasImage = true;
                        }
                        if ($block['type'] === 'tool_result') {
                            $hasToolResult = true;
                            $toolResultData = json_decode($block['content'], true) ?? $block['content'];
                        }
                    }
                }
                break;
            }
        }

        // Get user prompt text
        $promptText = '';
        if ($latestUserMessage && is_array($latestUserMessage['content'])) {
            foreach ($latestUserMessage['content'] as $block) {
                if ($block['type'] === 'text') {
                    $promptText = $block['text'];
                }
            }
        }

        // Case A: Tool output has been executed and returned
        if ($hasToolResult && $toolResultData) {
            $city = $toolResultData['city'] ?? 'Ahmedabad';
            $temp = $toolResultData['temperature'] ?? '38°C';
            $cond = $toolResultData['condition'] ?? 'Sunny';
            $humid = $toolResultData['humidity'] ?? '45%';
            
            $responseText = "Based on the weather tool execution results, here is the current weather forecast for **{$city}**:\n\n" .
                           "- **Temperature**: {$temp}\n" .
                           "- **Condition**: {$cond}\n" .
                           "- **Humidity**: {$humid}\n\n" .
                           "It is currently very warm and pleasant in {$city}. Please let me know if you need weather forecasts for other cities!";
                           
            yield from $this->yieldMockText($responseText);
            return;
        }

        // Case B: Prompt triggered tool use request
        if (preg_match('/(weather|temp|forecast|temperature).*in\s+([a-zA-Z\s\-\,]+)/i', $promptText, $matches)) {
            $city = trim($matches[2]);
            $toolUseId = 'toolu_mock_' . uniqid();
            
            yield [
                'type' => 'content_block_start',
                'index' => 1,
                'content_block' => [
                    'type' => 'tool_use',
                    'id' => $toolUseId,
                    'name' => 'get_weather',
                    'input' => []
                ]
            ];

            // Send partial JSON chunk updates to simulate stream
            $jsonStr = json_encode(['city' => $city]);
            for ($i = 0; $i < strlen($jsonStr); $i += 2) {
                yield [
                    'type' => 'content_block_delta',
                    'index' => 1,
                    'delta' => [
                        'type' => 'input_json_delta',
                        'partial_json' => substr($jsonStr, $i, 2)
                    ]
                ];
                usleep(15000);
            }

            yield [
                'type' => 'content_block_stop',
                'index' => 1
            ];

            yield [
                'type' => 'message_delta',
                'delta' => [
                    'stop_reason' => 'tool_use'
                ]
            ];
            return;
        }

        // Case C: Vision payload image description
        if ($hasImage) {
            $responseText = "I have successfully received and analyzed your uploaded image in Mock Mode.\n\n" .
                           "**Visual Analysis Report:**\n" .
                           "- **Mime Type**: Valid JPG/PNG file\n" .
                           "- **Claude Description**: This is a sample image uploaded to the local Laravel database. It contains technical layout specs, interface boundaries, or graphic visual assets relevant to your prompt.\n\n" .
                           "Please let me know if you have any questions regarding how the Base64 conversion and payload encoding works!";
            yield from $this->yieldMockText($responseText);
            return;
        }

        // Case D: General text query mock streaming
        $responseText = "Hello! I am Claude (running in **Mock Fallback Mode** because the configured Anthropic API Key has expired or lacks sufficient credits).\n\n" .
                       "Here is a simulated response to your question: \"*{$promptText}*\"\n\n" .
                       "You can still fully evaluate this demo using these simulated flows:\n" .
                       "- **Function Calling**: Ask *\"What is the weather in Ahmedabad?\"* or *\"Check temperature in New York\"*\n" .
                       "- **Vision Upload**: Drag/attach any JPEG/PNG image and ask *\"Describe this image\"*\n\n" .
                       "The backend architecture (Repositories, Services, Actions, and SSE stream buffers) remains completely functional and ready. Once you configure a funded `ANTHROPIC_API_KEY` in your `.env` file, the app will instantly resume streaming live API responses from Anthropic!";
                       
        yield from $this->yieldMockText($responseText);
    }

    /**
     * Splits text into space-separated chunks and yields them at intervals to simulate real streaming.
     */
    protected function yieldMockText(string $text): Generator
    {
        $words = explode(' ', $text);
        foreach ($words as $index => $word) {
            $content = ($index === 0 ? '' : ' ') . $word;
            yield [
                'type' => 'content_block_delta',
                'index' => 0,
                'delta' => [
                    'type' => 'text_delta',
                    'text' => $content
                ]
            ];
            usleep(25000); // 25ms delay between words
        }
    }
}
