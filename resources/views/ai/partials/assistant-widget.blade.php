<div id="ai-assistant-widget" class="ai-widget" data-widget-url="{{ route('ai.assistant.widget') }}" data-store-url="{{ route('ai.assistant.store') }}" data-module="{{ request()->route()?->getName() }}">
    <section id="ai-assistant-panel" class="ai-widget-panel" hidden>
        <header class="ai-widget-header">
            <div>
                <p class="ai-widget-kicker">School ERP</p>
                <h3>Software Assistant</h3>
            </div>
            <button type="button" class="ai-widget-close" data-ai-close aria-label="Close assistant">×</button>
        </header>
        <div id="ai-assistant-messages" class="ai-widget-messages">
            <p class="ai-widget-empty">Ask how to use students, attendance, exams, fees, or reports.</p>
        </div>
        <form id="ai-assistant-form" class="ai-widget-form">
            <textarea name="question" rows="2" required placeholder="How can I register a new student?"></textarea>
            <button type="submit">Send</button>
        </form>
    </section>
    <button type="button" id="ai-assistant-toggle" class="ai-widget-toggle" aria-expanded="false" aria-controls="ai-assistant-panel">
        Help Assistant
    </button>
</div>
<script>
    (function () {
        const root = document.getElementById('ai-assistant-widget');
        if (!root) return;

        const panel = document.getElementById('ai-assistant-panel');
        const toggle = document.getElementById('ai-assistant-toggle');
        const messages = document.getElementById('ai-assistant-messages');
        const form = document.getElementById('ai-assistant-form');
        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        let loaded = false;

        function escapeHtml(value) {
            return String(value)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function render(items) {
            if (!items.length) {
                messages.innerHTML = '<p class="ai-widget-empty">Ask how to use students, attendance, exams, fees, or reports.</p>';
                return;
            }

            messages.innerHTML = items.map(function (item) {
                const role = item.role === 'user' ? 'user' : 'assistant';
                return '<div class="ai-widget-bubble ai-widget-' + role + '"><p>' + escapeHtml(item.content).replace(/\n/g, '<br>') + '</p></div>';
            }).join('');
            messages.scrollTop = messages.scrollHeight;
        }

        async function loadMessages() {
            const response = await fetch(root.dataset.widgetUrl, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (!response.ok) return;
            const data = await response.json();
            render(data.messages || []);
            loaded = true;
        }

        function setOpen(open) {
            panel.hidden = !open;
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            toggle.textContent = open ? 'Close' : 'Help Assistant';
            if (open && !loaded) {
                loadMessages();
            }
        }

        toggle.addEventListener('click', function () {
            setOpen(panel.hidden);
        });
        root.querySelector('[data-ai-close]')?.addEventListener('click', function () {
            setOpen(false);
        });

        form.addEventListener('submit', async function (event) {
            event.preventDefault();
            const question = form.question.value.trim();
            if (!question) return;

            const button = form.querySelector('button');
            button.disabled = true;
            form.question.value = '';

            try {
                const response = await fetch(root.dataset.storeUrl, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({
                        question: question,
                        module: root.dataset.module || null
                    })
                });
                const data = await response.json();
                if (!response.ok) {
                    throw new Error(data.message || 'The assistant could not answer just now.');
                }
                render(data.messages || []);
            } catch (error) {
                render([{ role: 'assistant', content: error.message || 'The assistant could not answer just now.' }]);
            } finally {
                button.disabled = false;
                form.question.focus();
            }
        });
    })();
</script>
