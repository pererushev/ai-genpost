<?php

namespace Tests\Feature;

use App\Enums\PostStatus;
use App\Jobs\GeneratePostJob;
use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class PostApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_post_and_dispatch_job(): void
    {
        Queue::fake();

        $response = $this->postJson('/api/posts', [
            'topic' => 'Тестовая тема для поста',
        ]);

        $response->assertCreated()
            ->assertJson([
                'topic' => 'Тестовая тема для поста',
                'status' => 'pending',
            ]);

        $this->assertDatabaseHas('posts', [
            'topic' => 'Тестовая тема для поста',
            'status' => PostStatus::Pending->value,
        ]);

        Queue::assertPushed(GeneratePostJob::class);
    }

    public function test_can_show_post(): void
    {
        $post = Post::create([
            'topic' => 'Тема',
            'content' => 'Контент поста',
            'status' => PostStatus::Generated,
        ]);

        $this->getJson('/api/posts/'.$post->id)
            ->assertOk()
            ->assertJson([
                'id' => $post->id,
                'status' => 'generated',
                'content' => 'Контент поста',
            ]);
    }

    public function test_demo_page_loads(): void
    {
        $this->get('/')->assertOk()->assertSee('AI-Генератор постов');
    }
}
