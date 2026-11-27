<?php

namespace App\Http\Controllers\Mail;

use App\Http\Controllers\Controller;
use App\Services\Gmail\GmailClient;
use App\Services\Gmail\GmailTokenManager;
use App\Services\Gmail\GoogleOAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class GmailConnectionController extends Controller
{
    public function __construct(
        private readonly GoogleOAuthService $oauth,
        private readonly GmailTokenManager $tokens,
        private readonly GmailClient $gmail,
    ) {}

    public function redirect(Request $request): RedirectResponse
    {
        $state = Str::random(40);
        $request->session()->put('google_oauth_state', $state);

        return redirect()->away($this->oauth->authorizationUrl($state));
    }

    public function callback(Request $request): RedirectResponse
    {
        $expectedState = (string) $request->session()->pull('google_oauth_state', '');

        if ($expectedState === '' || ! hash_equals($expectedState, (string) $request->query('state'))) {
            return redirect()->route('mailbox')->withErrors(['gmail' => 'The Google sign in expired. Please try again.']);
        }

        if ($request->filled('error') || ! $request->filled('code')) {
            return redirect()->route('mailbox')->withErrors(['gmail' => 'Gmail was not connected.']);
        }

        $tokens = $this->oauth->exchangeCode((string) $request->query('code'));
        $googleEmail = $this->gmail->profileEmail($tokens['access_token']);

        $this->tokens->saveConnection($request->user(), $tokens, $googleEmail);

        return redirect()->route('mailbox')->with('status', "Connected {$googleEmail}. Pick a range and press Sync.");
    }
}
