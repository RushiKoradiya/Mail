<?php

namespace App\Http\Controllers\Mail;

use App\Enums\MailboxTab;
use App\Enums\SyncRange;
use App\Http\Controllers\Controller;
use App\Http\Requests\Mail\MailboxRequest;
use App\Http\Resources\EmailDetailResource;
use App\Models\Email;
use App\Services\Assistant\SuggestionChips;
use App\Services\Mail\HtmlMailResponder;
use App\Services\Mail\MailboxQuery;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class MailboxController extends Controller
{
    public function __construct(
        private readonly MailboxQuery $mailboxQuery,
        private readonly HtmlMailResponder $htmlResponder,
        private readonly SuggestionChips $suggestionChips,
    ) {}

    public function index(MailboxRequest $request): View
    {
        $user = $request->user();
        $tab = $request->tab();
        $sortsByPriority = $request->sortsByPriority();

        return view('mailbox.index', [
            'emails' => $this->mailboxQuery->page($user, $tab, $sortsByPriority),
            'tabCounts' => $this->mailboxQuery->tabCounts($user),
            'tabs' => MailboxTab::cases(),
            'currentTab' => $tab,
            'sortsByPriority' => $sortsByPriority,
            'gmailAccount' => $user->gmailAccount,
            'syncRanges' => SyncRange::cases(),
            'suggestionChips' => $this->suggestionChips->available($user),
        ]);
    }

    public function show(Email $email): EmailDetailResource
    {
        return new EmailDetailResource($email->load(['body', 'replies' => fn ($query) => $query->orderBy('sent_at')]));
    }

    public function html(Request $request, Email $email): Response
    {
        return $this->htmlResponder->respond($email->load('body'), $request->boolean('images'));
    }
}
