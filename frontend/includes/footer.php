

    <!-- Fixed footer (non-intrusive) -->
    <footer id="appFooter" class="fixed left-0 right-0 bottom-0 bg-white/90 border-t border-neutral-200 shadow-soft text-neutral-600 z-20">
        <div class="max-w-7xl mx-auto px-6 py-3 flex items-center justify-between text-sm">
            <div>© <span id="footerYear"></span> Student Organization Portal</div>
            <div class="hidden sm:flex gap-4">
                <a href="#" class="hover:underline">About</a>
                <a href="#" class="hover:underline">Privacy</a>
                <a href="#" class="hover:underline">Contact</a>
            </div>
        </div>
    </footer>

    <script>
        // Ensure footer does not cover page content: add body padding equal to footer height
        (function () {
            var f = document.getElementById('appFooter');
            var setPadding = function () {
                if (!f) return;
                var h = f.offsetHeight || 56;
                document.body.style.paddingBottom = h + 'px';
            };
            window.addEventListener('resize', setPadding);
            document.addEventListener('DOMContentLoaded', function () { document.getElementById('footerYear').textContent = new Date().getFullYear(); setPadding(); });
            // in case footer is loaded late
            setTimeout(setPadding, 200);
        })();
    </script>

    <!-- No Bootstrap JS needed - using Tailwind CSS with custom vanilla JS -->

    <!-- Botpress webchat -->
    <script src="https://cdn.botpress.cloud/webchat/v3.5/inject.js"></script>
    <script src="https://files.bpcontent.cloud/2025/11/30/13/20251130130830-S1SQLBFQ.js" defer></script>

    <!-- Chatbot widget -->
    <div id="chatbotRoot">
        <button id="chatToggleBtn" aria-label="Open chat" class="fixed right-6 bottom-20 bg-sksu-green-600 text-white w-14 h-14 rounded-full shadow-glow flex items-center justify-center z-50 hover:scale-105 transition-transform">
            <i class="bi bi-chat-dots text-2xl"></i>
        </button>

        <div id="chatModal" class="hidden fixed right-6 bottom-36 w-80 bg-white rounded-2xl shadow-2xl z-50 overflow-hidden flex flex-col">
            <div class="px-4 py-3 bg-gradient-to-r from-sksu-green-500 to-sksu-green-600 text-white flex items-center justify-between">
                <div class="font-semibold">Help Chat</div>
                <button id="chatCloseBtn" class="text-white/90 hover:text-white"><i class="bi bi-x-lg"></i></button>
            </div>
            <div id="chatMessages" class="p-3 space-y-3 h-56 overflow-y-auto text-sm text-neutral-700 bg-neutral-50"></div>
            <div class="p-3 border-t border-neutral-100 bg-white">
                <div class="flex gap-2">
                    <input id="chatInput" class="flex-1 px-3 py-2 rounded-xl border border-neutral-200 focus:ring-2 focus:ring-sksu-green-200 outline-none" placeholder="Ask a question...">
                    <button id="chatSendBtn" class="px-3 py-2 rounded-xl bg-sksu-green-500 text-white">Send</button>
                </div>
                <div class="text-xs text-neutral-500 mt-2">This is a simple assistant. For unresolved issues, click <a href="mailto:admin@example.com" class="text-sksu-green-600 underline">contact admin</a>.</div>
            </div>
        </div>
    </div>

    <script>
        (function(){
            const chatToggle = document.getElementById('chatToggleBtn');
            const chatModal = document.getElementById('chatModal');
            const chatClose = document.getElementById('chatCloseBtn');
            const chatSend = document.getElementById('chatSendBtn');
            const chatInput = document.getElementById('chatInput');
            const chatMessages = document.getElementById('chatMessages');

            const canned = [
                {q: 'how to create org', a: 'Go to Create Organization and upload accreditation. Admin review required.'},
                {q: 'preview pdf', a: 'Use the View button on documents. If preview fails, download the file.'},
                {q: 'rate org', a: 'Click Rate on an organization card and submit your rating.'}
            ];

            function appendMessage(text, from){
                const el = document.createElement('div');
                el.className = from==='user' ? 'text-right' : '';
                el.innerHTML = '<div class="inline-block px-3 py-2 rounded-lg '+(from==='user'?'bg-sksu-green-500 text-white':'bg-white border border-neutral-200 text-neutral-800')+'">'+text+'</div>';
                chatMessages.appendChild(el);
                chatMessages.scrollTop = chatMessages.scrollHeight;
            }

            function replyTo(msg){
                const m = msg.toLowerCase();
                for (let i=0;i<canned.length;i++){
                    if (m.indexOf(canned[i].q) !== -1){ appendMessage(canned[i].a, 'bot'); return; }
                }
                appendMessage('I did not understand. Try: "how to create org", "preview pdf", or "rate org".', 'bot');
            }

            chatToggle.addEventListener('click', function(){ chatModal.classList.toggle('hidden'); chatInput.focus(); });
            chatClose.addEventListener('click', function(){ chatModal.classList.add('hidden'); });
            chatSend.addEventListener('click', function(){ const v = chatInput.value.trim(); if(!v) return; appendMessage(v, 'user'); chatInput.value = ''; setTimeout(()=>replyTo(v), 400); });
            chatInput.addEventListener('keydown', function(e){ if(e.key === 'Enter'){ e.preventDefault(); chatSend.click(); } });

            // initial greeting
            setTimeout(()=>{ appendMessage('Hi! I can help with common tasks: create org, preview PDF, rate org.', 'bot'); }, 700);
        })();
    </script>
</body>
</html>

