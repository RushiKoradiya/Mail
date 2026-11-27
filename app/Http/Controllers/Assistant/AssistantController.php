<?php

namespace App\Http\Controllers\Assistant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Assistant\AskAssistantRequest;
use App\Http\Resources\EmailListItemResource;
use App\Services\Assistant\AssistantAnswer;
use App\Services\Assistant\MailAssistant;
use App\Services\Assistant\SuggestionChips;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AssistantController extends Controller
{
    public function __construct(
        private readonly MailAssistant $assistant,
        private readonly SuggestionChips $chips,
    ) {}

    public function ask(AskAssistantRequest $request): JsonResponse
    {
        return $this->respond($this->assistant->ask($request->user(), $request->validated('question')));
    }

    public function chip(Request $request, string $chipKey): JsonResponse
    {
        $answer = $this->chips->answer($request->user(), $chipKey);

        abort_if($answer === null, 404);

        return $this->respond($answer);
    }

    private function respond(AssistantAnswer $answer): JsonResponse
    {
        return response()->json([
            'answer' => $answer->answer,
            'used_ai' => $answer->usedAi,
            'emails' => EmailListItemResource::collection($answer->emails)->resolve(),
        ]);
    }
}
