<template>
  <div class="flex h-screen w-screen overflow-hidden font-sans bg-cyber-bg text-cyber-darkText">
    <!-- Sidebar (Dark Panel) -->
    <aside class="w-80 bg-cyber-sidebar border-r border-cyber-border flex flex-col flex-shrink-0 z-20">
      <!-- Sidebar Header -->
      <div class="p-4 border-b border-cyber-border flex items-center justify-between">
        <h1 class="font-bold text-lg flex items-center gap-2 text-white">
          <span class="w-2.5 h-2.5 bg-cyber-accent rounded-full animate-pulse shadow-lg shadow-cyber-accent"></span>
          Cyber Chat
        </h1>
        <button
          @click="startNewChat"
          class="p-1.5 hover:bg-cyber-surface text-gray-400 hover:text-white rounded-lg transition-all duration-200 border border-transparent hover:border-cyber-border"
          title="New Chat"
        >
          <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
          </svg>
        </button>
      </div>

      <!-- Conversations List -->
      <div class="flex-1 overflow-y-auto p-2 space-y-1.5">
        <div v-if="conversations.length === 0" class="text-xs text-cyber-lightText text-center py-8">
          No active sessions.
        </div>
        <button
          v-for="conv in conversations"
          :key="conv.id"
          @click="selectConversation(conv.id)"
          class="w-full text-left p-3 rounded-xl transition-all duration-200 flex items-center justify-between group border border-transparent"
          :class="currentConversationId === conv.id ? 'bg-cyber-surface/90 border-cyber-accent/30 text-white font-medium shadow-md shadow-black/30' : 'hover:bg-cyber-surface/40 text-cyber-lightText'"
        >
          <span class="truncate pr-2 text-xs flex-1">{{ conv.title || 'New Chat' }}</span>
          <span class="text-[10px] text-cyber-lightText font-normal shrink-0">{{ formatDate(conv.updated_at) }}</span>
        </button>
      </div>

      <!-- Sidebar Footer -->
      <div class="p-4 border-t border-cyber-border text-center text-[10px] text-cyber-lightText">
        Secure AI Connection Enabled
      </div>
    </aside>

    <!-- Main Content Area -->
    <main class="flex-1 flex flex-col min-w-0 bg-cyber-bg relative z-10">
      <!-- Top Header -->
      <header class="h-14 border-b border-cyber-border flex items-center justify-between px-6 bg-cyber-sidebar/85 backdrop-blur-md shrink-0 shadow-lg z-10">
        <div class="flex items-center gap-3">
          <span class="font-semibold text-xs tracking-wider text-white uppercase bg-cyber-surface/80 border border-cyber-border px-3 py-1 rounded-full">
            {{ activeConversationTitle || 'System Terminal' }}
          </span>
        </div>
        <div v-if="isGenerating" class="flex items-center gap-2 text-xs text-cyber-secondary font-medium">
          <span class="w-2 h-2 bg-cyber-secondary rounded-full animate-ping"></span>
          Generating response...
        </div>
      </header>

      <!-- Messages Stream -->
      <div ref="messageContainer" class="flex-1 overflow-y-auto p-6 md:p-8 space-y-6 bg-gradient-to-b from-cyber-bg to-cyber-sidebar/40">
        <!-- Welcoming view -->
        <div v-if="messages.length === 0" class="h-full flex flex-col items-center justify-center text-center p-6 max-w-lg mx-auto">
          <div class="w-16 h-16 bg-gradient-to-tr from-cyber-accent to-cyber-secondary rounded-2xl flex items-center justify-center text-white mb-4 shadow-xl shadow-cyber-accent/20 border border-white/10">
            <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 9l3 3-3 3m5 0h3M5 20h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
            </svg>
          </div>
          <h2 class="text-xl font-bold mb-2 text-white">Interactive Terminal Console</h2>
          <p class="text-xs text-cyber-lightText max-w-sm">
            Deploy natural language processing prompts, vision uploads, and Weather API execution integrations instantly.
          </p>
        </div>

        <div
          v-for="msg in messages"
          :key="msg.id"
          class="fade-in"
        >
          <!-- User message -->
          <div v-if="msg.role === 'user'" class="flex justify-end pl-12">
            <div class="max-w-2xl bg-cyber-surface border border-cyber-accent/20 rounded-2xl p-4 shadow-xl shadow-black/40 space-y-3">
              <!-- Uploaded Image -->
              <div v-if="msg.image_path || msg.local_preview" class="max-w-md overflow-hidden rounded-lg border border-cyber-border">
                <img :src="msg.image_path ? '/storage/' + msg.image_path : msg.local_preview" alt="Uploaded Image" class="max-h-64 object-contain mx-auto" />
              </div>
              <p v-if="msg.content" class="text-xs leading-relaxed text-gray-100 whitespace-pre-wrap font-sans">{{ msg.content }}</p>
              
              <!-- Tool Result Display -->
              <div v-if="msg.tool_results && !msg.content" class="space-y-2">
                <div v-for="tr in msg.tool_results" :key="tr.tool_use_id" class="bg-cyber-bg border border-cyber-secondary/30 rounded-xl p-3 text-[11px] font-mono text-cyber-secondary space-y-1 shadow-inner">
                  <div class="font-semibold flex items-center gap-1.5 text-white">
                    <svg class="w-3.5 h-3.5 text-cyber-secondary" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>Tool result injected</span>
                  </div>
                  <div>ID: {{ tr.tool_use_id }}</div>
                  <pre class="bg-black/30 p-2 rounded mt-1 overflow-x-auto text-[10px]">{{ JSON.stringify(tr.content, null, 2) }}</pre>
                </div>
              </div>
            </div>
          </div>

          <!-- Assistant message -->
          <div v-else class="flex justify-start pr-12">
            <div class="max-w-3xl space-y-4">
              <!-- Avatar -->
              <div class="flex items-center gap-2.5">
                <div class="w-6 h-6 bg-gradient-to-tr from-cyber-accent to-cyber-secondary rounded-lg flex items-center justify-center text-white text-[10px] font-bold shadow shadow-cyber-accent/20">AI</div>
                <span class="text-[10px] text-cyber-lightText font-semibold uppercase tracking-wider font-mono">Assistant</span>
              </div>
              
              <!-- Content -->
              <div class="pl-8 space-y-4">
                <div
                  v-if="msg.content"
                  class="prose-cyber text-xs leading-relaxed text-gray-200"
                  v-html="formattedText(msg.content)"
                ></div>

                <!-- Tool Calls & Results Logs (Futuristic HUD Style) -->
                <div v-if="msg.tool_calls && msg.tool_calls.length > 0" class="space-y-3">
                  <div
                    v-for="tool in msg.tool_calls"
                    :key="tool.id"
                    class="bg-cyber-surface/90 border border-cyber-accent/35 rounded-xl p-4 text-[11px] font-sans space-y-2.5 max-w-xl shadow-lg"
                  >
                    <!-- Header -->
                    <div class="flex items-center text-white font-semibold gap-1.5">
                      <div class="p-1 rounded bg-cyber-accent/20 border border-cyber-accent/30">
                        <svg class="w-3.5 h-3.5 text-cyber-accent" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.3 0-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                        </svg>
                      </div>
                      <span>Function Requested: <span class="font-mono bg-cyber-bg border border-cyber-border px-1.5 py-0.5 rounded text-cyber-accent font-medium">{{ tool.name }}</span></span>
                    </div>

                    <!-- Input Parameters -->
                    <div class="bg-black/40 p-2.5 rounded-lg border border-cyber-border font-mono text-gray-300">
                      <strong>Input:</strong> {{ JSON.stringify(tool.input) }}
                    </div>

                    <!-- Tool Result -->
                    <div v-if="getToolResultForId(msg, tool.id)" class="space-y-2 mt-2">
                      <div class="flex items-center text-cyber-secondary font-semibold gap-1 text-[10px]">
                        <svg class="w-3.5 h-3.5 text-cyber-secondary" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>System Resolved Output</span>
                      </div>
                      <div class="bg-black/30 border border-cyber-secondary/20 text-cyber-secondary p-2.5 rounded-lg font-mono">
                        <strong>Output:</strong> {{ JSON.stringify(getToolResultForId(msg, tool.id)) }}
                      </div>
                    </div>
                    <div v-else class="flex items-center gap-1.5 text-cyber-accent animate-pulse mt-2 text-[10px]">
                      <span class="w-1.5 h-1.5 bg-cyber-accent rounded-full animate-ping"></span>
                      <span>Processing Weather Database...</span>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Chat Bottom Input Area -->
      <footer class="p-4 md:p-6 bg-cyber-bg shrink-0 border-t border-cyber-border/40">
        <div class="max-w-3xl mx-auto space-y-4">
          <!-- Thumbnail preview of attached image -->
          <div v-if="imagePreview" class="relative inline-block border border-cyber-border rounded-xl p-1 bg-cyber-surface shadow-xl">
            <img :src="imagePreview" alt="Attachment" class="h-20 w-20 object-cover rounded-lg" />
            <button
              @click="clearAttachment"
              class="absolute -top-2 -right-2 bg-red-600 text-white rounded-full p-1 shadow hover:bg-red-500 transition-colors"
              title="Remove Attachment"
            >
              <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
              </svg>
            </button>
          </div>

          <!-- Main Input Field Container -->
          <div class="bg-cyber-surface border border-cyber-border rounded-2xl shadow-xl p-3 relative flex flex-col focus-within:border-cyber-accent/60 transition-all duration-200">
            <textarea
              ref="textInput"
              v-model="inputText"
              @keydown.enter.exact.prevent="handleSubmit"
              placeholder="Inject prompt message..."
              rows="1"
              :disabled="isGenerating"
              class="w-full resize-none outline-none border-none text-xs py-1.5 px-2 max-h-40 min-h-[36px] bg-transparent text-white placeholder-gray-500 disabled:opacity-50"
            ></textarea>

            <div class="flex items-center justify-between border-t border-cyber-border/50 pt-2.5 mt-2.5 px-2">
              <div class="flex items-center gap-2">
                <!-- Image Attachment Button -->
                <button
                  type="button"
                  @click="triggerImageSelect"
                  :disabled="isGenerating"
                  class="p-1.5 hover:bg-cyber-border text-gray-400 hover:text-white rounded-lg transition-all duration-200 disabled:opacity-50"
                  title="Upload Image"
                >
                  <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                  </svg>
                </button>
                <input
                  ref="imageInput"
                  type="file"
                  accept="image/png, image/jpeg, image/jpg"
                  class="hidden"
                  @change="handleImageChange"
                />
              </div>

              <div class="flex items-center gap-2">
                <!-- Stop Generation Button -->
                <button
                  v-if="isGenerating"
                  type="button"
                  @click="stopGeneration"
                  class="bg-red-600/20 hover:bg-red-600 border border-red-500/40 text-red-200 rounded-xl py-1.5 px-3.5 text-xs font-semibold flex items-center gap-1.5 shadow transition-all duration-200"
                >
                  <span class="w-2 h-2 bg-red-400 rounded-full animate-ping"></span>
                  Stop
                </button>

                <!-- Send Button -->
                <button
                  type="button"
                  @click="handleSubmit"
                  :disabled="isGenerating || (!inputText.trim() && !selectedImage)"
                  class="bg-gradient-to-r from-cyber-accent to-cyber-secondary hover:brightness-110 disabled:from-gray-800 disabled:to-gray-800 disabled:hover:brightness-100 disabled:opacity-30 text-white rounded-xl p-2 transition-all duration-300 shadow-md shadow-cyber-accent/10"
                >
                  <svg class="w-5 h-5 transform rotate-90" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                  </svg>
                </button>
              </div>
            </div>
          </div>
        </div>
      </footer>
    </main>
  </div>
</template>

<script setup>
import { ref, onMounted, nextTick, computed } from 'vue';
import axios from 'axios';

// States
const conversations = ref([]);
const currentConversationId = ref(null);
const messages = ref([]);
const inputText = ref('');
const selectedImage = ref(null);
const imagePreview = ref(null);
const isGenerating = ref(false);

const imageInput = ref(null);
const textInput = ref(null);
const messageContainer = ref(null);

let activeEventSource = null;

// Temporary holder for streaming message content
const streamingMessage = ref(null);

// Get current conversation title
const activeConversationTitle = computed(() => {
  if (currentConversationId.value) {
    const conv = conversations.value.find(c => c.id === currentConversationId.value);
    return conv ? conv.title : 'Active Chat';
  }
  return null;
});

// Auto grow text area
onMounted(() => {
  loadConversations();
});

// Format Date
const formatDate = (dateStr) => {
  if (!dateStr) return '';
  const date = new Date(dateStr);
  return date.toLocaleDateString([], { month: 'short', day: 'numeric' });
};

// API calls
const loadConversations = async () => {
  try {
    const response = await axios.get('/api/conversations');
    conversations.value = response.data;
  } catch (error) {
    console.error('Error fetching conversations:', error);
  }
};

const selectConversation = async (id) => {
  stopGeneration();
  currentConversationId.value = id;
  try {
    const response = await axios.get(`/api/conversations/${id}`);
    messages.value = response.data.messages;
    scrollToBottom();
  } catch (error) {
    console.error('Error loading conversation details:', error);
  }
};

const startNewChat = () => {
  stopGeneration();
  currentConversationId.value = null;
  messages.value = [];
  inputText.value = '';
  clearAttachment();
};

const triggerImageSelect = () => {
  imageInput.value.click();
};

const handleImageChange = (e) => {
  const file = e.target.files[0];
  if (!file) return;

  // Validate format
  if (!['image/png', 'image/jpeg', 'image/jpg'].includes(file.type)) {
    alert('Please upload a PNG or JPEG image.');
    return;
  }

  // Validate size (max 5MB)
  if (file.size > 5 * 1024 * 1024) {
    alert('Image must be under 5MB.');
    return;
  }

  selectedImage.value = file;

  const reader = new FileReader();
  reader.onload = (event) => {
    imagePreview.value = event.target.result;
  };
  reader.readAsDataURL(file);
};

const clearAttachment = () => {
  selectedImage.value = null;
  imagePreview.value = null;
  if (imageInput.value) imageInput.value.value = '';
};

// Scroll to bottom helper
const scrollToBottom = () => {
  nextTick(() => {
    if (messageContainer.value) {
      messageContainer.value.scrollTop = messageContainer.value.scrollHeight;
    }
  });
};

// Execute tool results lookups
const getToolResultForId = (msg, toolId) => {
  // If streaming
  if (msg.id === 'streaming') {
    const toolCall = msg.tool_calls.find(c => c.id === toolId);
    if (!toolCall) return null;
    const matched = msg.tool_results.find(r => r.tool_use_id === toolId || r.name === toolCall.name);
    return matched ? matched.content : null;
  }

  // Otherwise locate in DB messages
  const msgIdx = messages.value.findIndex(m => m.id === msg.id);
  if (msgIdx === -1) return null;

  const nextMsg = messages.value[msgIdx + 1];
  if (nextMsg && nextMsg.role === 'user' && nextMsg.tool_results) {
    const matched = nextMsg.tool_results.find(r => r.tool_use_id === toolId);
    return matched ? matched.content : null;
  }

  return null;
};

// Markdown inline parser
const formattedText = (text) => {
  if (!text) return '';
  
  const lines = text.split('\n');
  const result = [];
  let inCodeBlock = false;
  let inList = false;
  let listType = null; // 'ul' or 'ol'
  let codeBuffer = [];
  
  for (let i = 0; i < lines.length; i++) {
    const line = lines[i];
    
    // Code block check
    if (line.trim().startsWith('```')) {
      if (inCodeBlock) {
        result.push(`<pre class="bg-black/40 border border-cyber-border text-gray-200 p-4 rounded-lg my-3 overflow-x-auto font-mono text-[11px] leading-relaxed"><code>${codeBuffer.join('\n')}</code></pre>`);
        codeBuffer = [];
        inCodeBlock = false;
      } else {
        inCodeBlock = true;
      }
      continue;
    }
    
    if (inCodeBlock) {
      codeBuffer.push(line);
      continue;
    }
    
    // Unordered lists (- item)
    if (line.trim().startsWith('- ') || line.trim().startsWith('* ')) {
      if (!inList || listType !== 'ul') {
        if (inList) result.push(`</${listType}>`);
        result.push('<ul class="list-disc pl-5 my-2">');
        inList = true;
        listType = 'ul';
      }
      const content = line.trim().substring(2);
      result.push(`<li class="mb-1">${parseInline(content)}</li>`);
      continue;
    }
    
    // Ordered lists (1. item)
    if (/^\s*\d+\.\s+/.test(line)) {
      if (!inList || listType !== 'ol') {
        if (inList) result.push(`</${listType}>`);
        result.push('<ol class="list-decimal pl-5 my-2">');
        inList = true;
        listType = 'ol';
      }
      const content = line.trim().replace(/^\d+\.\s+/, '');
      result.push(`<li class="mb-1">${parseInline(content)}</li>`);
      continue;
    }
    
    // Empty line
    if (line.trim() === '') {
      if (inList) {
        result.push(`</${listType}>`);
        inList = false;
        listType = null;
      }
      continue;
    }
    
    // Paragraph
    if (inList) {
      result.push(`</${listType}>`);
      inList = false;
      listType = null;
    }
    result.push(`<p class="mb-2 leading-relaxed">${parseInline(line)}</p>`);
  }
  
  if (inList) {
    result.push(`</${listType}>`);
  }
  
  return result.join('');
};

const parseInline = (text) => {
  // Simple HTML escaping to avoid injections
  let escaped = text
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;');

  // Bold
  escaped = escaped.replace(/\*\*([^\*]+)\*\*/g, '<strong class="font-bold text-white">$1</strong>');
  
  // Inline code block
  escaped = escaped.replace(/`([^`]+)`/g, '<code class="bg-cyber-sidebar border border-cyber-border text-cyber-secondary font-mono px-1 py-0.5 rounded text-[11px]">$1</code>');
  
  return escaped;
};

// Handle Form Submission
const handleSubmit = async () => {
  if (isGenerating.value) return;
  
  const text = inputText.value.trim();
  const file = selectedImage.value;
  
  if (!text && !file) return;

  inputText.value = '';
  const isNew = currentConversationId.value === null;

  // Add temporary user message to UI immediately for better UX
  const tempUserMessage = {
    id: 'temp_' + Date.now(),
    role: 'user',
    content: text,
    image_path: file ? null : null, // Will load the real path from DB response
    created_at: new Date().toISOString()
  };

  // If local preview is available, display it in the temp bubble
  if (file && imagePreview.value) {
    // Show a temporary base64 image in UI until we fetch the saved one
    tempUserMessage.image_path = null;
    tempUserMessage.local_preview = imagePreview.value;
  }
  
  messages.value.push(tempUserMessage);
  scrollToBottom();
  clearAttachment();

  try {
    isGenerating.value = true;
    let response;

    // Send payload to DB action endpoints
    if (file) {
      const formData = new FormData();
      if (currentConversationId.value) {
        formData.append('conversation_id', currentConversationId.value);
      }
      formData.append('prompt', text);
      formData.append('image', file);
      
      response = await axios.post('/api/chat/image', formData, {
        headers: { 'Content-Type': 'multipart/form-data' }
      });
    } else {
      response = await axios.post('/api/chat/send', {
        conversation_id: currentConversationId.value,
        message: text
      });
    }

    const resData = response.data;
    const conversationId = resData.conversation.id;
    currentConversationId.value = conversationId;

    // Update messages lists to match db records (replacing temps)
    messages.value = resData.conversation.messages;

    if (isNew) {
      await loadConversations();
    }

    // Connect to Server Sent Events for response streaming
    connectToStream(conversationId);

  } catch (error) {
    console.error('Error submitting prompt:', error);
    alert(error.response?.data?.message || 'Failed to submit message.');
    isGenerating.value = false;
    // Remove temp message on error
    messages.value = messages.value.filter(m => m.id !== tempUserMessage.id);
  }
};

// Connect to Server-Sent Events (SSE) Stream
const connectToStream = (conversationId) => {
  // Create temporary streaming placeholder message in UI
  streamingMessage.value = {
    id: 'streaming',
    role: 'assistant',
    content: '',
    tool_calls: [],
    tool_results: []
  };
  messages.value.push(streamingMessage.value);
  scrollToBottom();

  const streamUrl = `/api/chat/stream?conversation_id=${conversationId}`;
  activeEventSource = new EventSource(streamUrl);

  activeEventSource.onmessage = (event) => {
    const data = JSON.parse(event.data);

    if (data.type === 'text') {
      streamingMessage.value.content += data.content;
      scrollToBottom();
    } 
    else if (data.type === 'tool_requested') {
      streamingMessage.value.tool_calls.push({
        id: 'temp_' + Date.now() + '_' + Math.random().toString(36).substr(2, 5),
        name: data.name,
        input: data.input
      });
      scrollToBottom();
    } 
    else if (data.type === 'tool_executed') {
      streamingMessage.value.tool_results.push({
        tool_use_id: null, // Mapped via name match
        name: data.name,
        content: data.result
      });
      scrollToBottom();
    } 
    else if (data.type === 'error') {
      console.error('Stream error message received:', data.content);
      alert('Error during generation: ' + data.content);
      activeEventSource.close();
      finalizeGeneration();
    } 
    else if (data.type === 'done') {
      activeEventSource.close();
      finalizeGeneration();
    }
  };

  activeEventSource.onerror = (err) => {
    console.error('EventSource connection lost/failed:', err);
    activeEventSource.close();
    finalizeGeneration();
  };
};

const stopGeneration = () => {
  if (activeEventSource) {
    activeEventSource.close();
    activeEventSource = null;
    finalizeGeneration();
  }
};

const finalizeGeneration = async () => {
  isGenerating.value = false;
  streamingMessage.value = null;
  activeEventSource = null;
  
  if (currentConversationId.value) {
    // Reload official conversation payload from DB to synchronize history
    const response = await axios.get(`/api/conversations/${currentConversationId.value}`);
    messages.value = response.data.messages;
    await loadConversations(); // Sync titles
    scrollToBottom();
  }
};
</script>
