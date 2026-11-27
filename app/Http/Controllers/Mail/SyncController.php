<?php

namespace App\Http\Controllers\Mail;

use App\Http\Controllers\Controller;
use App\Http\Requests\Mail\SyncMailRequest;
use App\Services\Mail\MailSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class SyncController extends Controller
{
    public function __construct(private readonly MailSyncService $syncService) {}

    public function store(SyncMailRequest $request): JsonResponse|RedirectResponse
    {
        $result = $this->syncService->sync($request->user(), $request->range());

        if (! $request->expectsJson()) {
            return redirect()->route('mailbox')->with('status', $result->message());
        }

        return response()->json($result->toArray());
    }
}
