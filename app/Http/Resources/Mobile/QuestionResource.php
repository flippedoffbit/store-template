<?php

namespace App\Http\Resources\Mobile;

use App\Models\ProductQuestion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A customer question and its answers. `status` is a plain string column
 * ('pending' by default) — there is no enum cast on ProductQuestion, so it is
 * emitted as-is. Answers carry an `is_official` flag for store replies.
 *
 * @mixin ProductQuestion
 */
class QuestionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'body' => $this->body,
            'status' => $this->status,
            'answer_count' => (int) $this->answer_count,
            'author_name' => $this->whenLoaded('user', fn () => $this->user?->name ?? 'Anonymous', 'Anonymous'),
            'created_at' => $this->created_at?->toIso8601String(),
            'answers' => $this->whenLoaded('answers', fn () => $this->answers->map(fn ($answer) => [
                'id' => $answer->id,
                'body' => $answer->body,
                'is_official' => (bool) $answer->is_official,
                'author_name' => $answer->relationLoaded('author')
                    ? ($answer->author?->name ?? 'Anonymous')
                    : 'Anonymous',
                'created_at' => $answer->created_at?->toIso8601String(),
            ])->values()),
        ];
    }
}
