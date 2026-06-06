<?php

namespace App\Services;

use OpenAI\Laravel\Facades\OpenAI;

class AiPostGenerator
{
    public function generate(string $topic, ?string $existingContent = null): string
    {
        if (! config('openai.api_key')) {
            return $this->mockGenerate($topic, $existingContent);
        }

        $prompt = $existingContent
            ? "Перепиши следующий пост на тему «{$topic}», сделай текст свежее и интереснее:\n\n{$existingContent}"
            : "Напиши короткий пост для соцсети (3–5 абзацев) на тему: «{$topic}». Пиши на русском, живым языком.";

        $response = OpenAI::chat()->create([
            'model' => config('services.openai.model', 'gpt-4o-mini'),
            'messages' => [
                ['role' => 'system', 'content' => 'Ты — копирайтер для соцсетей. Пиши только текст поста, без заголовков и пояснений.'],
                ['role' => 'user', 'content' => $prompt],
            ],
            'max_tokens' => 800,
        ]);

        return trim($response->choices[0]->message->content ?? '');
    }

    private function mockGenerate(string $topic, ?string $existingContent = null): string
    {
        if ($existingContent) {
            return "✨ Обновлённый пост на тему «{$topic}»\n\n".
                "Это демо-режим без OpenAI API. Текст переписан локально.\n\n".
                substr($existingContent, 0, 200).'…';
        }

        return "📝 Пост на тему «{$topic}»\n\n".
            "Это демо-режим: задайте OPENAI_API_KEY в .env для реальной генерации через AI.\n\n".
            "Тема «{$topic}» — отличный повод поделиться мыслями с аудиторией. ".
            "Расскажите, почему это важно именно сейчас, приведите пример из жизни ".
            "и завершите пост вопросом к читателям — так вы получите больше вовлечённости.";
    }
}
