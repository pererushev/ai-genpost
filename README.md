# AI-Генератор постов

Laravel-приложение с публичным демо, очередями, OpenAI и админкой Filament.

## Возможности

- **Публичная страница** (`/`) — поле «Введите тему», кнопка «Сгенерировать», polling API каждые 2 сек
- **Очередь** — `GeneratePostJob` создаёт пост со статусом `pending` → `generated`
- **Filament** — список постов, цветной бейдж статуса, action «Переписать с помощью AI»
- **OpenAI** — реальная генерация при наличии `OPENAI_API_KEY`, иначе демо-режим

## Быстрый старт (локально)

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan db:seed

# Терминал 1 — сервер
php artisan serve

# Терминал 2 — воркер очереди
php artisan queue:work
```

Откройте http://localhost:8000

## Filament (админка)

Filament устанавливается через Composer — лицензия не нужна.

Админка: `/admin`  
Логин: `admin@example.com` / `password`

В таблице постов:
- **Бейдж статуса** — жёлтый (ожидание), зелёный (готово), красный (ошибка)
- **«Переписать с помощью AI»** — в строке таблицы и массовое действие

## Переменные окружения

| Переменная | Описание |
|---|---|
| `OPENAI_API_KEY` | Ключ OpenAI (опционально, без него — демо-текст) |
| `OPENAI_MODEL` | Модель, по умолчанию `gpt-4o-mini` |
| `QUEUE_CONNECTION` | `database` (prod) или `sync` (локально без воркера) |
| `DB_*` | SQLite локально, PostgreSQL/MySQL на проде |

## Деплой

### Railway

1. Создайте проект на [railway.app](https://railway.app), подключите репозиторий
2. Добавьте **PostgreSQL** plugin
3. Добавьте сервис **Web** (Dockerfile) — переменные из `.env.example`
4. Добавьте сервис **Worker** с командой:  
   `php artisan queue:work --sleep=3 --tries=3`
5. Общие env для обоих сервисов: `APP_KEY`, `DATABASE_URL`, `QUEUE_CONNECTION=database`

### Render

1. New → Blueprint → подключите репозиторий (`render.yaml` подхватится автоматически)
2. Задайте `OPENAI_API_KEY` в Environment

## API

```
POST /api/posts   { "topic": "тема поста" }
GET  /api/posts/{id}
```

## Структура

```
app/
  Enums/PostStatus.php
  Jobs/GeneratePostJob.php, RewritePostJob.php
  Filament/Resources/Posts/PostResource.php
  Services/AiPostGenerator.php
resources/views/demo.blade.php
```
