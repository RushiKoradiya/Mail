<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Errors we expect and can explain to the user. Each one carries a stable
 * code the browser can switch on, so controllers never need to catch them.
 */
abstract class MailMindException extends RuntimeException
{
    abstract public function errorCode(): string;

    public function status(): int
    {
        return 422;
    }

    public function render(Request $request): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'error' => $this->errorCode(),
                'message' => $this->getMessage(),
            ], $this->status());
        }

        return redirect()->route('mailbox')->withErrors(['mailmind' => $this->getMessage()]);
    }
}
