<div
    class="fixed bottom-6 right-6 sm:bottom-8 sm:right-8 z-50 print:hidden max-w-[calc(100vw-3rem)]"
    style="position: fixed; bottom: 24px; right: 24px; z-index: 60;"
    x-data="{
        open: false,
        loading: false,
        input: '',
        quickPrompts: [
            'Best camera phone under TT$4,500',
            'Digicel & Bmobile AWS Band 4 check',
            'Global vs. Chinese ROM differences',
            'How do VIP XP & discounts work?'
        ],
        messages: [
            {
                sender: 'bot',
                text: 'Hi! I am the GSM Galaxy Sales Assistant. Ask me about OIS camera phones, Digicel/Bmobile AWS Band 4 compatibility, Global vs. CN ROMs, or VIP discounts.',
                products: [],
                actions: []
            }
        ],
        async sendMessage(text = null) {
            const query = (text ?? this.input).trim();
            if (query.length < 2 || this.loading) {
                return;
            }
            this.messages.push({ sender: 'user', text: query, products: [], actions: [] });
            this.input = '';
            this.loading = true;
            this.$nextTick(() => this.scrollToBottom());

            try {
                const token = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
                const response = await fetch('{{ route('chatbot.query') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token
                    },
                    body: JSON.stringify({ message: query })
                });
                const data = await response.json();
                this.messages.push({
                    sender: 'bot',
                    text: data.reply || 'Sorry, I could not process that request right now.',
                    products: Array.isArray(data.products) ? data.products : [],
                    actions: Array.isArray(data.actions) ? data.actions : []
                });
            } catch (e) {
                this.messages.push({
                    sender: 'bot',
                    text: 'Something went wrong connecting to the assistant. You can reach our support team directly below.',
                    products: [],
                    actions: [{ label: 'Contact Technical Support', url: '{{ route('contact.index') }}' }]
                });
            } finally {
                this.loading = false;
                this.$nextTick(() => this.scrollToBottom());
            }
        },
        scrollToBottom() {
            const box = this.$refs.chatBody;
            if (box) {
                box.scrollTop = box.scrollHeight;
            }
        }
    }"
>
    <!-- Chat Window -->
    <div
        x-show="open"
        x-transition
        style="display: none;"
        class="mb-4 w-80 sm:w-96 max-w-full bg-white rounded-lg shadow-md border border-gray-200 overflow-hidden flex flex-col"
        role="dialog"
        aria-label="GSM Galaxy Virtual Sales Assistant"
    >
        <!-- Header -->
        <div class="bg-brand-dark text-white px-4 py-3 flex items-center justify-between border-b border-gray-800">
            <div>
                <h3 class="text-sm font-bold leading-tight">GSM Galaxy Sales Assistant</h3>
                <p class="text-xs text-gray-300">Trinidad &amp; Tobago Smartphone Help</p>
            </div>
            <button type="button" @click="open = false" aria-label="Close chat" class="text-gray-300 hover:text-white text-xl font-bold leading-none px-1">
                &times;
            </button>
        </div>

        <!-- Messages -->
        <div x-ref="chatBody" class="p-4 space-y-3 max-h-96 overflow-y-auto bg-brand-light/40 text-xs">
            <template x-for="(msg, idx) in messages" :key="idx">
                <div :class="msg.sender === 'user' ? 'flex justify-end' : 'flex justify-start'">
                    <div
                        class="max-w-[88%] rounded-xl px-3.5 py-2.5 shadow-sm"
                        :class="msg.sender === 'user' ? 'bg-brand-purple text-white' : 'bg-white border border-gray-200 text-gray-800'"
                    >
                        <p class="leading-relaxed" x-text="msg.text"></p>

                        <!-- Recommended Products -->
                        <template x-if="msg.products && msg.products.length > 0">
                            <div class="mt-2.5 space-y-2">
                                <template x-for="prod in msg.products" :key="prod.url">
                                    <a :href="prod.url" class="block p-2.5 rounded-lg bg-brand-light/60 hover:bg-purple-50 border border-gray-200 hover:border-brand-purple transition no-underline">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="font-bold text-brand-dark" x-text="prod.name"></span>
                                            <span class="font-bold text-brand-purple shrink-0" x-text="prod.price_ttd"></span>
                                        </div>
                                        <p class="text-[11px] text-gray-500 mt-0.5" x-text="prod.specs"></p>
                                    </a>
                                </template>
                            </div>
                        </template>

                        <!-- Action Links -->
                        <template x-if="msg.actions && msg.actions.length > 0">
                            <div class="mt-2.5 flex flex-wrap gap-1.5">
                                <template x-for="action in msg.actions" :key="action.url + action.label">
                                    <a :href="action.url" class="inline-flex items-center px-2.5 py-1 rounded-md bg-brand-blue hover:bg-brand-purple text-white text-[11px] font-semibold transition no-underline" x-text="action.label + ' →'"></a>
                                </template>
                            </div>
                        </template>
                    </div>
                </div>
            </template>

            <div x-show="loading" class="flex justify-start">
                <div class="bg-white border border-gray-200 rounded-xl px-3.5 py-2 text-gray-500">
                    Checking live inventory...
                </div>
            </div>
        </div>

        <!-- Quick Replies -->
        <div class="px-3 py-2 bg-white border-t border-gray-100 flex flex-wrap gap-1.5">
            <template x-for="prompt in quickPrompts" :key="prompt">
                <button
                    type="button"
                    @click="sendMessage(prompt)"
                    :disabled="loading"
                    class="px-2.5 py-1 rounded-full bg-brand-light hover:bg-purple-100 text-brand-dark hover:text-brand-purple border border-gray-200 text-[11px] font-medium transition disabled:opacity-50"
                    x-text="prompt"
                ></button>
            </template>
        </div>

        <!-- Input Bar -->
        <form @submit.prevent="sendMessage()" class="p-3 bg-white border-t border-gray-200 flex items-center gap-2">
            <label for="chatbot-input" class="sr-only">Ask a question</label>
            <input
                type="text"
                id="chatbot-input"
                name="chatbot_message"
                x-model="input"
                placeholder="Ask about phones, ROMs, Band 4, VIP..."
                class="flex-1 rounded-lg border-gray-300 text-xs focus:border-brand-purple focus:ring-brand-purple"
                autocomplete="off"
            >
            <button
                type="submit"
                :disabled="loading"
                class="px-3.5 py-2 rounded-lg bg-brand-purple hover:bg-brand-blue text-white text-xs font-semibold transition disabled:opacity-50"
            >
                Send
            </button>
        </form>
    </div>

    <!-- Floating Circular Trigger Button -->
    <div class="flex justify-end">
        <button
            type="button"
            @click="open = !open"
            title="Ask GSM Galaxy"
            class="h-14 w-14 rounded-full bg-brand-purple hover:bg-purple-900 text-white inline-flex items-center justify-center shadow-md border border-purple-900/20 transition focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brand-purple"
            aria-label="Ask GSM Galaxy"
        >
            <svg x-show="!open" xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
            </svg>
            <svg x-show="open" style="display: none;" xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
            <span class="sr-only">Ask GSM Galaxy</span>
        </button>
    </div>
</div>
