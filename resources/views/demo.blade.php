<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>AI-Генератор постов</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: system-ui, -apple-system, sans-serif;
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            color: #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }
        .card {
            width: 100%;
            max-width: 640px;
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 1rem;
            padding: 2rem;
            box-shadow: 0 25px 50px -12px rgba(0,0,0,.5);
        }
        h1 { margin: 0 0 .5rem; font-size: 1.75rem; }
        .subtitle { color: #94a3b8; margin-bottom: 1.5rem; font-size: .95rem; }
        label { display: block; font-weight: 600; margin-bottom: .5rem; font-size: .875rem; }
        input[type="text"] {
            width: 100%;
            padding: .75rem 1rem;
            border: 1px solid #475569;
            border-radius: .5rem;
            background: #0f172a;
            color: #f1f5f9;
            font-size: 1rem;
        }
        input[type="text"]:focus { outline: 2px solid #6366f1; border-color: transparent; }
        button {
            margin-top: 1rem;
            width: 100%;
            padding: .875rem;
            border: none;
            border-radius: .5rem;
            background: #6366f1;
            color: #fff;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: background .15s;
        }
        button:hover:not(:disabled) { background: #4f46e5; }
        button:disabled { opacity: .6; cursor: not-allowed; }
        .result {
            margin-top: 1.5rem;
            padding: 1.25rem;
            border-radius: .5rem;
            background: #0f172a;
            border: 1px solid #334155;
            display: none;
        }
        .result.visible { display: block; }
        .status {
            display: inline-block;
            padding: .25rem .75rem;
            border-radius: 9999px;
            font-size: .75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: .05em;
            margin-bottom: .75rem;
        }
        .status-pending { background: #854d0e; color: #fef08a; }
        .status-generated { background: #14532d; color: #86efac; }
        .status-failed { background: #7f1d1d; color: #fca5a5; }
        .content { white-space: pre-wrap; line-height: 1.6; }
        .spinner { display: inline-block; animation: spin 1s linear infinite; }
        @keyframes spin { to { transform: rotate(360deg); } }
        .admin-link { display: block; margin-top: 1.5rem; text-align: center; color: #818cf8; font-size: .875rem; }
    </style>
</head>
<body>
    <div class="card">
        <h1>AI-Генератор постов</h1>
        <p class="subtitle">Введите тему — AI напишет пост для соцсети</p>

        <form id="generate-form">
            <label for="topic">Введите тему</label>
            <input type="text" id="topic" name="topic" placeholder="Например: продуктивность удалёнщика" required minlength="3" maxlength="500">
            <button type="submit" id="submit-btn">Сгенерировать</button>
        </form>

        <div id="result" class="result">
            <span id="status-badge" class="status status-pending"></span>
            <div id="content" class="content"></div>
        </div>

        <a href="/admin" class="admin-link">→ Админка Filament</a>
    </div>

    <script>
        const form = document.getElementById('generate-form');
        const topicInput = document.getElementById('topic');
        const submitBtn = document.getElementById('submit-btn');
        const resultEl = document.getElementById('result');
        const statusBadge = document.getElementById('status-badge');
        const contentEl = document.getElementById('content');

        let pollTimer = null;

        const statusLabels = {
            pending: 'Генерация…',
            generated: 'Готово',
            failed: 'Ошибка',
        };

        function setStatus(status) {
            statusBadge.textContent = statusLabels[status] || status;
            statusBadge.className = 'status status-' + status;
        }

        function stopPolling() {
            if (pollTimer) {
                clearInterval(pollTimer);
                pollTimer = null;
            }
        }

        async function pollPost(id) {
            const res = await fetch('/api/posts/' + id);
            const data = await res.json();

            setStatus(data.status);

            if (data.status === 'pending') {
                contentEl.innerHTML = '<span class="spinner">⏳</span> AI пишет пост…';
                return;
            }

            stopPolling();
            submitBtn.disabled = false;

            if (data.status === 'generated') {
                contentEl.textContent = data.content;
            } else {
                contentEl.textContent = data.error_message || 'Не удалось сгенерировать пост';
            }
        }

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            stopPolling();

            submitBtn.disabled = true;
            resultEl.classList.add('visible');
            setStatus('pending');
            contentEl.innerHTML = '<span class="spinner">⏳</span> Отправляем задачу…';

            try {
                const res = await fetch('/api/posts', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ topic: topicInput.value.trim() }),
                });

                if (!res.ok) {
                    const err = await res.json();
                    throw new Error(err.message || 'Ошибка запроса');
                }

                const data = await res.json();
                pollPost(data.id);
                pollTimer = setInterval(() => pollPost(data.id), 2000);
            } catch (err) {
                stopPolling();
                submitBtn.disabled = false;
                setStatus('failed');
                contentEl.textContent = err.message;
            }
        });
    </script>
</body>
</html>
