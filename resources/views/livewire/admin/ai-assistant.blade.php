<div
    x-data="{
        open: false,
        autoScroll() {
            this.$nextTick(() => {
                const el = document.getElementById('ai-chat-messages');
                if (el) el.scrollTop = el.scrollHeight;
            });
        }
    }"
    x-on:livewire:updated.window="autoScroll()"
    class="relative"
>
    {{-- ── Floating Trigger Button ─────────────────────────────────── --}}
    <button
        x-on:click="open = !open"
        title="AI Assistant"
        class="fixed bottom-6 right-6 z-50 flex items-center gap-2 px-4 py-3 rounded-2xl shadow-2xl
               bg-gradient-to-br from-violet-600 to-indigo-700 text-white text-sm font-semibold
               hover:from-violet-500 hover:to-indigo-600 active:scale-95 transition-all duration-200
               ring-2 ring-white/20 dark:ring-white/10"
    >
        {{-- Sparkle icon --}}
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3
                     m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374
                     3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z" />
        </svg>
        <span x-show="!open">AI Assistant</span>
        <span x-show="open">Close</span>

        {{-- Pulsing dot when thinking --}}
        @if($thinking)
            <span class="absolute -top-1 -right-1 flex h-3 w-3">
                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-amber-400 opacity-75"></span>
                <span class="relative inline-flex rounded-full h-3 w-3 bg-amber-400"></span>
            </span>
        @endif
    </button>

    {{-- ── Slide-Over Panel ───────────────────────────────────────── --}}
    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 translate-x-full"
        x-transition:enter-end="opacity-100 translate-x-0"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100 translate-x-0"
        x-transition:leave-end="opacity-0 translate-x-full"
        x-cloak
        class="fixed bottom-20 right-4 z-50 w-[370px] max-h-[82vh] flex flex-col
               rounded-2xl shadow-2xl border border-white/10
               bg-slate-900/95 backdrop-blur-xl text-white overflow-hidden"
        style="will-change: transform, opacity;"
    >
        {{-- Header --}}
        <div class="flex items-center gap-3 px-4 py-3 border-b border-white/10
                    bg-gradient-to-r from-violet-700/80 to-indigo-700/80 flex-shrink-0">
            <div class="flex items-center justify-center w-8 h-8 rounded-xl bg-white/20">
                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3
                             m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374
                             3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z" />
                </svg>
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-sm font-bold leading-none">LYR AI Assistant</p>
                <p class="text-[10px] text-white/60 mt-0.5">Powered by DeepSeek · Live data access</p>
            </div>
            <div class="flex items-center gap-1">
                <button
                    wire:click="clearHistory"
                    title="Clear conversation"
                    class="p-1.5 rounded-lg hover:bg-white/10 text-white/50 hover:text-white transition-colors"
                >
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                </button>
                <button
                    x-on:click="open = false"
                    title="Close"
                    class="p-1.5 rounded-lg hover:bg-white/10 text-white/50 hover:text-white transition-colors"
                >
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>

        {{-- Quick suggestion chips --}}
        @if(count($history) <= 1)
        <div class="px-3 pt-3 flex flex-wrap gap-2 flex-shrink-0">
            @foreach([
                'Pending bookings today',
                'Revenue this month',
                "Courts available Oct 1",
                'Unpaid GCash bookings',
            ] as $suggestion)
            <button
                wire:click="$set('message', '{{ $suggestion }}')"
                class="text-[11px] px-3 py-1.5 rounded-full bg-white/10 hover:bg-white/20
                       text-white/70 hover:text-white border border-white/10 transition-colors"
            >
                {{ $suggestion }}
            </button>
            @endforeach
        </div>
        @endif

        {{-- Messages --}}
        <div
            id="ai-chat-messages"
            class="flex-1 overflow-y-auto px-4 py-3 space-y-4 min-h-0 scrollbar-thin
                   scrollbar-thumb-white/10 scrollbar-track-transparent"
        >
            @foreach($history as $msg)
                @if($msg['role'] === 'user')
                    {{-- User bubble --}}
                    <div class="flex justify-end">
                        <div class="max-w-[85%] px-3 py-2 rounded-2xl rounded-br-sm
                                    bg-violet-600 text-white text-sm leading-relaxed">
                            {{ $msg['content'] }}
                        </div>
                    </div>
                @elseif($msg['role'] === 'assistant')
                    {{-- Assistant bubble --}}
                    <div class="flex items-start gap-2">
                        <div class="flex-shrink-0 w-6 h-6 rounded-full bg-gradient-to-br
                                    from-violet-500 to-indigo-600 flex items-center justify-center mt-0.5">
                            <svg class="w-3 h-3 text-white" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M10 2a1 1 0 011 1v1a1 1 0 11-2 0V3a1 1 0 011-1zm4 8a4 4 0 11-8 0 4 4 0 018 0zm-.464 4.95l.707.707a1 1 0 001.414-1.414l-.707-.707a1 1 0 00-1.414 1.414zm2.12-10.607a1 1 0 010 1.414l-.706.707a1 1 0 11-1.414-1.414l.707-.707a1 1 0 011.414 0zM17 11a1 1 0 100-2h-1a1 1 0 100 2h1zm-7 4a1 1 0 011 1v1a1 1 0 11-2 0v-1a1 1 0 011-1zM5.05 6.464A1 1 0 106.465 5.05l-.708-.707a1 1 0 00-1.414 1.414l.707.707zm1.414 8.486l-.707.707a1 1 0 01-1.414-1.414l.707-.707a1 1 0 011.414 1.414zM4 11a1 1 0 100-2H3a1 1 0 000 2h1z" />
                            </svg>
                        </div>
                        <div class="max-w-[90%] px-3 py-2 rounded-2xl rounded-bl-sm
                                    bg-white/10 text-white/90 text-sm leading-relaxed">
                            @if(isset($msg['typing']) && $msg['typing'] && $msg['content'] === '')
                                {{-- Typing indicator --}}
                                <span class="flex items-center gap-1 py-1">
                                    <span class="w-1.5 h-1.5 bg-white/60 rounded-full animate-bounce [animation-delay:-0.3s]"></span>
                                    <span class="w-1.5 h-1.5 bg-white/60 rounded-full animate-bounce [animation-delay:-0.15s]"></span>
                                    <span class="w-1.5 h-1.5 bg-white/60 rounded-full animate-bounce"></span>
                                </span>
                            @else
                                {!! \Illuminate\Support\Str::markdown(e($msg['content'])) !!}
                            @endif
                        </div>
                    </div>
                @endif
            @endforeach
        </div>

        {{-- Error banner --}}
        @if($error)
            <div class="mx-3 mb-2 px-3 py-2 rounded-lg bg-red-500/20 border border-red-500/30 text-red-300 text-xs flex-shrink-0">
                ⚠️ {{ Str::limit($error, 100) }}
            </div>
        @endif

        {{-- Input area --}}
        <div class="flex-shrink-0 border-t border-white/10 px-3 py-3">
            <form wire:submit.prevent="send" class="flex items-end gap-2">
                <textarea
                    wire:model="message"
                    x-on:keydown.enter.prevent="if (!$event.shiftKey) { $wire.send(); }"
                    placeholder="Ask anything about your bookings..."
                    rows="1"
                    class="flex-1 resize-none rounded-xl bg-white/10 border border-white/10 text-white/90
                           placeholder-white/30 text-sm px-3 py-2.5 focus:outline-none focus:ring-2
                           focus:ring-violet-500/50 focus:border-violet-500/50 transition-colors
                           max-h-28 overflow-y-auto scrollbar-thin scrollbar-thumb-white/10"
                    x-on:input="$el.style.height = 'auto'; $el.style.height = Math.min($el.scrollHeight, 112) + 'px';"
                    :disabled="$wire.thinking"
                ></textarea>
                <button
                    type="submit"
                    :disabled="$wire.thinking || !$wire.message.trim()"
                    class="flex-shrink-0 w-9 h-9 rounded-xl flex items-center justify-center
                           bg-violet-600 hover:bg-violet-500 disabled:opacity-40 disabled:cursor-not-allowed
                           active:scale-95 transition-all"
                >
                    @if($thinking)
                        {{-- Spinner --}}
                        <svg class="w-4 h-4 text-white animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                        </svg>
                    @else
                        {{-- Send arrow --}}
                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                        </svg>
                    @endif
                </button>
            </form>
            <p class="text-[10px] text-white/30 mt-1.5 text-center">Enter to send · Shift+Enter for new line</p>
        </div>
    </div>
</div>
