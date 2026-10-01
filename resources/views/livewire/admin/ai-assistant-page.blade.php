<div
    class="flex h-[calc(100vh-4rem)] overflow-hidden"
        x-data="{
            autoScroll() {
                this.$nextTick(() => {
                    const el = document.getElementById('chat-messages');
                    if (el) el.scrollTop = el.scrollHeight;
                });
            }
        }"
        x-on:livewire:updated.window="autoScroll()"
    >

        {{-- ══════════════════════════════════════════════════════════
             LEFT SIDEBAR — Conversations + Usage Stats
        ═══════════════════════════════════════════════════════════════ --}}
        <aside class="w-72 flex-shrink-0 flex flex-col border-r border-slate-200 dark:border-slate-800
                       bg-slate-50 dark:bg-dark-800 overflow-hidden">

            {{-- Usage Stats Header --}}
            {{-- <div class="px-4 py-4 border-b border-slate-200 dark:border-slate-800
                        bg-gradient-to-br from-violet-600 to-indigo-700 text-white"> --}}
                {{-- <div class="flex items-center gap-2 mb-3">
                    <svg class="w-4 h-4 text-violet-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                    </svg>
                    <span class="text-sm font-bold">Usage Statistics</span>
                </div> --}}

                {{-- <div class="grid grid-cols-2 gap-2">
                    <div class="bg-white/10 rounded-xl px-3 py-2">
                        <p class="text-[10px] text-white/60 uppercase tracking-wide">Chats</p>
                        <p class="text-lg font-black leading-none">{{ number_format($usageStats['total_conversations']) }}</p>
                    </div>
                    <div class="bg-white/10 rounded-xl px-3 py-2">
                        <p class="text-[10px] text-white/60 uppercase tracking-wide">Tokens Used</p>
                        <p class="text-lg font-black leading-none">{{ number_format($usageStats['total_tokens']) }}</p>
                    </div>
                    <div class="bg-white/10 rounded-xl px-3 py-2">
                        <p class="text-[10px] text-white/60 uppercase tracking-wide">Input</p>
                        <p class="text-sm font-bold">{{ number_format($usageStats['total_prompt_tokens']) }}</p>
                    </div>
                    <div class="bg-white/10 rounded-xl px-3 py-2">
                        <p class="text-[10px] text-white/60 uppercase tracking-wide">Output</p>
                        <p class="text-sm font-bold">{{ number_format($usageStats['total_completion_tokens']) }}</p>
                    </div>
                </div> --}}

                {{-- Estimated cost --}}
                {{-- <div class="mt-3 bg-white/10 rounded-xl px-3 py-2 flex items-center justify-between">
                    <span class="text-[10px] text-white/60 uppercase tracking-wide">Est. Cost</span>
                    <span class="text-sm font-black text-amber-300">
                        ₱{{ number_format($usageStats['estimated_cost_php'], 4) }}
                    </span>
                </div> --}}

                {{-- Model badge --}}
                {{-- <div class="mt-2 flex items-center gap-1.5">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span class="text-[10px] text-white/50 font-mono truncate">{{ $usageStats['model'] }}</span>
                </div> --}}
            {{-- </div> --}}

            {{-- New Chat Button --}}
            <div class="px-3 py-3 border-b border-dark-200 dark:border-dark-800">
                <button
                    wire:click="newConversation"
                    class="w-full flex items-center justify-center gap-2 px-3 py-2.5 rounded-xl
                           bg-lime-900 hover:bg-lime-800 text-white text-sm font-semibold
                           transition-all active:scale-95"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    New Conversation
                </button>
            </div>

            {{-- Conversation List --}}
            <div class="flex-1 overflow-y-auto py-2 px-2 space-y-1">
                @forelse($conversations as $conv)
                    <div
                        wire:click="loadConversation({{ $conv->id }})"
                        class="group flex items-start gap-2 px-3 py-2.5 rounded-xl cursor-pointer transition-colors
                               {{ $conversationId === $conv->id
                                    ? 'bg-lime-100 dark:bg-dark-900/40 text-lime-700 dark:text-lime-300'
                                    : 'hover:bg-dark-100 dark:hover:bg-dark-800 text-dark-700 dark:text-dark-300' }}"
                    >
                        <svg class="w-3.5 h-3.5 mt-0.5 flex-shrink-0 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                        </svg>
                        <div class="flex-1 min-w-0">
                            <p class="text-xs font-medium truncate leading-snug">
                                {{ $conv->title }}
                            </p>
                            <p class="text-[10px] opacity-50 mt-0.5">
                                {{ $conv->created_at->diffForHumans() }} · {{ number_format($conv->totalTokens()) }} tok
                            </p>
                        </div>
                        {{-- Delete button --}}
                        <button
                            wire:click.stop="deleteConversation({{ $conv->id }})"
                            class="opacity-0 group-hover:opacity-100 flex-shrink-0 p-0.5 rounded hover:text-red-500 transition-all"
                            title="Delete"
                        >
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                @empty
                    <p class="text-xs text-slate-400 dark:text-slate-500 text-center py-6 px-3">
                        No conversations yet.<br>Start a new chat above.
                    </p>
                @endforelse
            </div>
        </aside>

        {{-- ══════════════════════════════════════════════════════════
             MAIN CHAT AREA
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="flex-1 flex flex-col min-w-0 bg-white dark:bg-slate-950">

            {{-- Chat header --}}
            <div class="flex-shrink-0 flex items-center gap-3 px-6 py-4 border-b border-slate-200 dark:border-slate-800">
                <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-lime-500 to-lime-600
                            flex items-center justify-center flex-shrink-0">
                    <svg  fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09ZM18.259 8.715 18 9.75l-.259-1.035a3.375 3.375 0 0 0-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 0 0 2.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 0 0 2.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 0 0-2.456 2.456ZM16.894 20.567 16.5 21.75l-.394-1.183a2.25 2.25 0 0 0-1.423-1.423L13.5 18.75l1.183-.394a2.25 2.25 0 0 0 1.423-1.423l.394-1.183.394 1.183a2.25 2.25 0 0 0 1.423 1.423l1.183.394-1.183.394a2.25 2.25 0 0 0-1.423 1.423Z" />
                    </svg>

                </div>
                <div class="flex-1 min-w-0">
                    <h1 class="text-base font-bold text-dark-900 dark:text-white truncate">
                        @if($conversationId)
                            {{ $conversations->firstWhere('id', $conversationId)?->title ?? 'Chat with Ben' }}
                        @else
                            Chat with Ben
                        @endif
                    </h1>
                    <p class="text-xs text-dark-400 dark:text-dark-500">
                        Ben · Bisaya-English AI · Live data access · Admin only
                    </p>
                </div>
                @if($thinking)
                    <div class="flex items-center gap-2 text-xs text-lime-500 dark:text-lime-400 font-medium">
                        <svg class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                        </svg>
                        Dali lang, ga-huna-huna pa si Ben...
                    </div>
                    </div>
                @endif
            </div>

            {{-- Messages area --}}
            <div id="chat-messages" class="flex-1 overflow-y-auto px-6 py-6 space-y-6">

                {{-- Quick suggestions — shown only when first message --}}
                @if(count($history) <= 1)
                    <div class="flex flex-col items-center justify-center py-8 space-y-4">
                        <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-lime-500 to-lime-600
                                    flex items-center justify-center shadow-lg shadow-lime-500/20">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09ZM18.259 8.715 18 9.75l-.259-1.035a3.375 3.375 0 0 0-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 0 0 2.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 0 0 2.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 0 0-2.456 2.456ZM16.894 20.567 16.5 21.75l-.394-1.183a2.25 2.25 0 0 0-1.423-1.423L13.5 18.75l1.183-.394a2.25 2.25 0 0 0 1.423-1.423l.394-1.183.394 1.183a2.25 2.25 0 0 0 1.423 1.423l1.183.394-1.183.394a2.25 2.25 0 0 0-1.423 1.423Z" />
                            </svg>

                        </div>
                        <div class="text-center">
                            <h2 class="text-lg font-bold text-slate-800 dark:text-white">Kumusta! Ako si Ben. 👋</h2>
                            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Naa koy access sa imong live data — courts, bookings, ug revenue. Unsa may gusto nimo hibaloan?</p>
                        </div>
                        <div class="grid grid-cols-2 gap-2 w-full max-w-lg mt-2">
                            @foreach([
                                ['icon' => '📊', 'text' => 'Ipakita ang dashboard stats'],
                                ['icon' => '⏳', 'text' => 'Pila ka pending bookings karon?'],
                                ['icon' => '💰', 'text' => 'Pila ang revenue this month?'],
                                ['icon' => '🏟️', 'text' => 'Available ba ang courts karon?'],
                            ] as $s)
                            <button
                                wire:click="$set('message', '{{ $s['text'] }}')"
                                class="flex items-center gap-2 px-4 py-3 rounded-xl text-sm text-left
                                       border border-slate-200 dark:border-slate-700
                                       hover:border-lime-400 dark:hover:border-lime-500
                                       hover:bg-lime-50 dark:hover:bg-lime-900/20
                                       text-slate-700 dark:text-slate-300 transition-all"
                            >
                                <span>{{ $s['icon'] }}</span>
                                <span>{{ $s['text'] }}</span>
                            </button>
                            @endforeach
                        </div>
                    </div>
                @endif

                @foreach($history as $msg)
                    @if($msg['role'] === 'user')
                        {{-- User message --}}
                        <div class="flex justify-end">
                            <div class="max-w-[70%] px-4 py-3 rounded-2xl rounded-br-sm
                                        bg-lime-900 text-white text-sm leading-relaxed shadow-sm">
                                {{ $msg['content'] }}
                            </div>
                        </div>
                    @elseif($msg['role'] === 'assistant')
                        {{-- Assistant message --}}
                        <div class="flex items-start gap-3">
                            <div class="flex-shrink-0 w-8 h-8 rounded-xl bg-gradient-to-br from-lime-800
                                        to-lime-600 flex items-center justify-center mt-0.5 shadow-sm">
                                <svg class="w-4 h-4 text-white" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M10 2a1 1 0 011 1v1a1 1 0 11-2 0V3a1 1 0 011-1zm4 8a4 4 0 11-8 0 4 4 0 018 0zm-.464 4.95l.707.707a1 1 0 001.414-1.414l-.707-.707a1 1 0 00-1.414 1.414zm2.12-10.607a1 1 0 010 1.414l-.706.707a1 1 0 11-1.414-1.414l.707-.707a1 1 0 011.414 0zM17 11a1 1 0 100-2h-1a1 1 0 100 2h1zm-7 4a1 1 0 011 1v1a1 1 0 11-2 0v-1a1 1 0 011-1zM5.05 6.464A1 1 0 106.465 5.05l-.708-.707a1 1 0 00-1.414 1.414l.707.707zm1.414 8.486l-.707.707a1 1 0 01-1.414-1.414l.707-.707a1 1 0 011.414 1.414zM4 11a1 1 0 100-2H3a1 1 0 000 2h1z" />
                                </svg>
                            </div>
                            <div class="max-w-[75%] px-4 py-3 rounded-2xl rounded-bl-sm
                                        bg-slate-100 dark:bg-slate-800 text-slate-800 dark:text-slate-100
                                        text-sm leading-relaxed shadow-sm prose prose-sm dark:prose-invert max-w-none">
                                @if(isset($msg['typing']) && $msg['typing'] && $msg['content'] === '')
                                    <span class="flex items-center gap-1 py-0.5">
                                        <span class="w-2 h-2 bg-slate-400 rounded-full animate-bounce [animation-delay:-0.3s]"></span>
                                        <span class="w-2 h-2 bg-slate-400 rounded-full animate-bounce [animation-delay:-0.15s]"></span>
                                        <span class="w-2 h-2 bg-slate-400 rounded-full animate-bounce"></span>
                                    </span>
                                @else
                                    {!! \Illuminate\Support\Str::markdown(e($msg['content'])) !!}
                                @endif
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>

            {{-- Error --}}
            @if($error)
                <div class="mx-6 mb-3 px-4 py-2.5 rounded-xl bg-red-50 dark:bg-red-900/20 border border-red-200
                            dark:border-red-800 text-red-600 dark:text-red-400 text-sm flex-shrink-0">
                    ⚠️ {{ Str::limit($error, 120) }}
                </div>
            @endif

            {{-- Input area --}}
            <div class="flex-shrink-0 border-t border-slate-200 dark:border-slate-800 px-6 py-4
                        bg-white dark:bg-slate-950">
                <form wire:submit.prevent="send" class="flex items-end gap-3">
                    <textarea
                        wire:model="message"
                        x-on:keydown.enter.prevent="if (!$event.shiftKey) { $wire.send(); }"
                        placeholder="I-type ang imong question para kang Ben..."
                        rows="1"
                        class="flex-1 resize-none rounded-2xl border border-slate-200 dark:border-slate-700
                               bg-slate-50 dark:bg-slate-900 text-slate-900 dark:text-white
                               placeholder-slate-400 dark:placeholder-slate-500 text-sm px-4 py-3
                               focus:outline-none focus:ring-2 focus:ring-lime-500/40 focus:border-lime-400
                               dark:focus:border-lime-500 transition-colors max-h-32 overflow-y-auto"
                        x-on:input="$el.style.height = 'auto'; $el.style.height = Math.min($el.scrollHeight, 128) + 'px';"
                        :disabled="$wire.thinking"
                    ></textarea>
                    <button
                        type="submit"
                        :disabled="$wire.thinking || !$wire.message.trim()"
                        class="flex-shrink-0 w-11 h-11 rounded-2xl flex items-center justify-center
                               bg-lime-600 hover:bg-lime-500 text-white
                               disabled:opacity-40 disabled:cursor-not-allowed
                               active:scale-95 transition-all shadow-sm shadow-lime-500/30"
                    >
                        @if($thinking)
                            <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                            </svg>
                        @else
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                            </svg>
                        @endif
                    </button>
                </form>
                <p class="text-[11px] text-slate-400 dark:text-slate-500 mt-2 text-center">
                    Enter para sugoon si Ben · Shift+Enter para bag-ong linya
                </p>
            </div>

        </div>{{-- end main --}}
</div>
