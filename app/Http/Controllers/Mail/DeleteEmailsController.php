<?php

namespace App\Http\Controllers\Mail;

use App\Http\Controllers\Controller;
use App\Http\Requests\Mail\DeleteEmailsRequest;
use App\Services\Mail\MailDeletionService;
use Illuminate\Http\JsonResponse;

class DeleteEmailsController extends Controller
{
    public function __construct(private readonly MailDeletionService $deletionService) {}

    public function __invoke(DeleteEmailsRequest $request): JsonResponse
    {
        $result = $this->deletionService->delete($request->user(), $request->emailIds());

        $deletedCount = count($result['deleted']);
        $message = $deletedCount === 1 ? 'Moved 1 mail to Gmail Trash.' : "Moved {$deletedCount} mails to Gmail Trash.";

        if ($result['failed'] !== []) {
            $message .= ' '.count($result['failed']).' could not be deleted, please try them again.';
        }

        return response()->json(['message' => $message] + $result);
    }
}
