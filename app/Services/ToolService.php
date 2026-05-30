<?php

namespace App\Services;

class ToolService
{
    /**
     * Get tool definitions in Anthropic Messages API format.
     */
    public function getToolDefinitions(): array
    {
        return [
            [
                'name' => 'get_weather',
                'description' => 'Get the current weather for a given city.',
                'input_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'city' => [
                            'type' => 'string',
                            'description' => 'The city name, e.g. Ahmedabad, New York, Tokyo',
                        ],
                    ],
                    'required' => ['city'],
                ],
            ]
        ];
    }

    /**
     * Execute a tool by name with the given input parameters.
     */
    public function execute(string $name, array $input): array
    {
        if ($name === 'get_weather') {
            $city = $input['city'] ?? 'Unknown';
            
            // Provide curated mock data
            $weatherData = [
                'ahmedabad' => ['temperature' => '38°C', 'condition' => 'Sunny', 'humidity' => '45%'],
                'new york' => ['temperature' => '22°C', 'condition' => 'Partly Cloudy', 'humidity' => '60%'],
                'tokyo' => ['temperature' => '18°C', 'condition' => 'Rainy', 'humidity' => '85%'],
                'london' => ['temperature' => '15°C', 'condition' => 'Drizzle', 'humidity' => '90%'],
                'sydney' => ['temperature' => '25°C', 'condition' => 'Clear', 'humidity' => '50%'],
            ];

            $key = strtolower(trim($city));
            $result = $weatherData[$key] ?? [
                'temperature' => rand(15, 40) . '°C',
                'condition' => ['Sunny', 'Cloudy', 'Rainy', 'Clear'][rand(0, 3)],
                'humidity' => rand(30, 95) . '%'
            ];

            // Ensure city is returned in the result
            $result['city'] = ucwords($city);

            return $result;
        }

        throw new \Exception("Tool {$name} is not implemented.");
    }
}
