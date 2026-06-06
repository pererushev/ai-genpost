<?php

namespace App\Http\Controllers\Api;

use App\Enums\PostStatus;
use App\Http\Controllers\Controller;
use App\Jobs\GeneratePostJob;
use App\Models\Post;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PostController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'topic' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $post = Post::create([
            'topic' => $validated['topic'],
            'status' => PostStatus::Pending,
        ]);

        GeneratePostJob::dispatch($post);

        return response()->json([
            'id' => $post->id,
            'topic' => $post->topic,
            'status' => $post->status->value,
            'content' => $post->content,
        ], 201);
    }

    public function show(Post $post): JsonResponse
    {
        return response()->json([
            'id' => $post->id,
            'topic' => $post->topic,
            'status' => $post->status->value,
            'status_label' => $post->status->label(),
            'content' => $post->content,
            'error_message' => $post->error_message,
            'created_at' => $post->created_at?->toIso8601String(),
        ]);
    }
}
