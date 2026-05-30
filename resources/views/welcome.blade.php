<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Claude Chat Demo | Anthropic Messages API Integration</title>
    <meta name="description" content="A demo application showcasing real-time AI interactions, streaming responses, and intelligent tool execution. Designed to demonstrate a modern, responsive user experience and advanced AI-powered workflows.">
    
    <!-- Google Fonts Preconnect -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <!-- Vite Styles and Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-claude-bg antialiased selection:bg-claude-accent selection:text-white">
    <div id="app"></div>
</body>
</html>
