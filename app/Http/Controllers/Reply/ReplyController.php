<?php

namespace App\Http\Controllers\Reply;

use App\Http\Controllers\Controller;
use App\Http\Requests\Reply\DraftReplyRequest;
use App\Http\Requests\Reply\SendReplyRequest;
use App\Models\Email;
use App\Services\Ai\ReplyDrafter;
use App\Services\Mail\ReplySender;
use Illuminate\Http\JsonResponse;

class ReplyController extends Controller
{
    public function __construct(
        private readonly ReplyDrafter $drafter,
        private readonly ReplySender $sender,
    ) {}

    public function draft(DraftReplyRequest $request, Email $email): JsonResponse
    {
        $reply = $this->drafter->draft($request->user(), $email->load('body'), $request->validated('draft'));

        return response()->json(['reply' => $reply]);
    }

    public function send(SendReplyRequest $request, Email $email): JsonResponse
    {
        $reply = $this->sender->send(
            $request->user(),
            $email,
            $request->validated('body'),
            $request->boolean('was_ai_generated'),
        );

        return response()->json([
            'message' => 'Reply sent in the same Gmail thread.',
            'reply' => [
                'id' => $reply->id,
                'body' => $reply->body,
                'sent_at_label' => $reply->sent_at->format('d M Y H:i'),
            ],
        ], 201);
    }
}
