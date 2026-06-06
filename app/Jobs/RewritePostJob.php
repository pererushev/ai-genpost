<?php

namespace App\Jobs;

use App\Enums\PostStatus;
use App\Models\Post;
use App\Services\AiPostGenerator;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class RewritePostJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public Post $post) {}

    public function handle(AiPostGenerator $generator): void
    {
        $content = $generator->generate(
            $this->post->topic,
            $this->post->content
        );

        $this->post->update([
            'content' => $content,
            'status' => PostStatus::Generated,
            'error_message' => null,
        ]);
    }

    public function failed(?Throwable $exception): void
    {
        $this->post->update([
            'status' => PostStatus::Failed,
            'error_message' => $exception?->getMessage() ?? 'Неизвестная ошибка',
        ]);
    }
}
