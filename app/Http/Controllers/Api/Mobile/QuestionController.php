<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Controller;
use App\Http\Resources\Mobile\QuestionResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Product Q&A. ProductQuestion has no status enum cast — `status` is a plain
 * string column defaulting to 'pending'. All questions are currently returned
 * (there is no moderation gate on read); tighten to a public status here if
 * one is introduced.
 */
class QuestionController extends Controller
{
    public function index(Product $product): AnonymousResourceCollection
    {
        $questions = $product->questions()
            ->with(['user', 'answers' => fn ($q) => $q->with('author')->latest('id')])
            ->latest()
            ->paginate(10);

        return QuestionResource::collection($questions);
    }

    public function store(Request $request, Product $product): JsonResponse
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $question = $product->questions()->create([
            'user_id' => $request->user()->id,
            'body' => $data['body'],
            'status' => 'pending',
            'answer_count' => 0,
        ]);

        $question->load('user', 'answers.author');

        return (new QuestionResource($question))->response()->setStatusCode(201);
    }
}
