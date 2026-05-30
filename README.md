# Laravel + Vue.js Anthropic Messages API Demo

This repository contains a production-quality demo application showcasing real-time streaming, Anthropic Tool Use (Function Calling), and Vision support using **Laravel 10**, **PHP 8.3**, **Vue 3 (Composition API)**, and the **Anthropic Messages API**.

---

## Technical Features

1. **Clean Architecture Guidelines**:
   - Isolates the data logic layer in `ConversationRepository`.
   - Delegates business logic execution to actions: `SendMessageAction` and `ExecuteToolAction`.
   - Encapsulates integration details inside `AnthropicService` and mock execution logic in `ToolService`.
   - Keeps controllers lean and focused solely on request parsing, validation, and JSON routing.

2. **Real-time Streaming (SSE)**:
   - Streams assistant replies token-by-token directly to the Vue frontend using Server-Sent Events (SSE).
   - Dynamically processes multi-turn loops for function calling on the fly over a single connection stream.

3. **Anthropic Tool Use (Function Calling)**:
   - Registers a `get_weather` function with Claude using JSON schemas.
   - Automatically intercepts tool calls requested by Claude, runs the mock service on the backend, saves the result, and transparently resumes streaming the final answer.
   - Shows live tool invocation states (`Tool Requested`, `Tool Executed`, `Tool Result`) visually to the user.

4. **Vision & Image Upload**:
   - Supports uploading JPG/PNG attachments up to 5MB.
   - Auto-converts files to base64 blocks and packages them in messages matching the Anthropic Vision payload syntax.

5. **Multi-turn Conversation History**:
   - Persists all exchanges in relational database tables: `chat_conversations` and `chat_messages`.
   - Reloads chat histories instantly upon sidebar selection and auto-generates titles based on the user's initial prompt.

---

## Installation & Setup

### 1. Prerequisites
- PHP 8.2 or 8.3
- Composer (v2+)
- Node.js (v18+) & NPM
- MySQL database (e.g. Laragon or standard server setup)

### 2. Quickstart Script

Clone the project to your local directory (or navigate to `c:\laragon\www\AI`), then run:

```bash
# 1. Install PHP dependencies
composer install

# 2. Install NPM dependencies
npm install

# 3. Create env configuration
cp .env.example .env

# 4. Generate application key
php artisan key:generate
```

### 3. Database Setup

Ensure your local MySQL server is running, and configure the `.env` settings:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=anthropic_demo
DB_USERNAME=root
DB_PASSWORD=

# Required Anthropic credentials
ANTHROPIC_API_KEY=your_anthropic_api_key_here
```

Once the database configuration is set:

```bash
# Link storage to serve uploaded images in the UI
php artisan storage:link

# Create database tables
php artisan migrate
```

### 4. Running Development Servers

Start the Laravel API server and the Vite asset server in separate terminals:

**Terminal 1 (Laravel Dev Server):**
```bash
php artisan serve
```

**Terminal 2 (Vite Development Builder):**
```bash
# Compile and build assets in development mode (or run npm run build for static production files)
npm run dev
```

Visit the application at `http://localhost:8000`.

---

## Architecture Breakdown

### API Endpoints
- `GET /api/conversations`: Fetch all active chat logs.
- `GET /api/conversations/{id}`: Reload historic message lines for a specific conversation.
- `POST /api/chat/send`: Save text prompt messages.
- `POST /api/chat/image`: Save image attachment upload prompts.
- `POST /api/chat/tool`: Trigger direct tool execution.
- `GET /api/chat/stream?conversation_id={id}`: Launch Server-Sent Event (SSE) message streams.

---

## Implementation Details

### Server-Sent Events (SSE) Flow
1. The frontend POSTs user prompts to `/api/chat/send` (or `/api/chat/image`), saving the input in the database and returning the conversation context.
2. The frontend connects to the `/api/chat/stream?conversation_id=xxx` stream using JavaScript `EventSource`.
3. The Laravel backend retrieves the conversation history, formats it, and makes a streaming request to Anthropic.
4. The response tokens are flushed to the output buffer line-by-line as `data: {"type": "text", "content": "..."}`.
5. When the stream completes, the backend saves the accumulated reply in the database and yields a `done` event.

### Tool Use (Function Calling) Flow
1. The backend passes tool schemas along with the messages payload to Anthropic.
2. If Anthropic requires a tool execution (like `get_weather`), the stream responds with a `tool_use` event.
3. The backend buffers the tool inputs, fires `tool_requested` to the client, calls `ExecuteToolAction`, saves the mock output to the database as a `user` role message, and fires a `tool_executed` SSE event.
4. The backend then transparently issues a new Anthropic request with the updated history and continues streaming the final answer to the client.
5. In the UI, users see a custom interactive card indicating the parameters and return output of the tool.

### Vision Flow
1. When an image is attached, `SendMessageAction` uploads the PNG/JPG file to the public disk (`storage/app/public/chat_images`).
2. Before calling Anthropic, `AnthropicService` reads the saved image, detects its mime type, encodes the contents to Base64, and inserts it as an `image` type block inside the content array:
   ```json
   {
     "type": "image",
     "source": {
       "type": "base64",
       "media_type": "image/png",
       "data": "..."
     }
   }
   ```
3. Claude analyzes the image and streams the description.
