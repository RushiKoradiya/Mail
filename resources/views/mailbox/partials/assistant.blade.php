<div class="assistant-backdrop hidden" id="assistant-backdrop"></div>

<aside class="assistant hidden" id="assistant" data-ask-url="{{ route('assistant.ask') }}" aria-label="Ask MailMind">
    <header class="assistant-header">
        <strong>Ask MailMind</strong>
        <button type="button" class="button button-ghost button-small" data-close-assistant>Close</button>
    </header>

    @if ($suggestionChips !== [])
        <div class="assistant-chips">
            @foreach ($suggestionChips as $chip)
                <button type="button" class="chip" data-chip-url="{{ route('assistant.chip', $chip['key']) }}">{{ $chip['label'] }}</button>
            @endforeach
        </div>
    @endif

    <div class="assistant-log" data-assistant-log>
        <p class="muted assistant-hint">Ask things like "show mails about invoices" or "what did Rahul send last week?". Chips above are answered instantly without AI.</p>
    </div>

    <form class="assistant-form" data-assistant-form>
        <input type="text" name="question" maxlength="500" placeholder="Ask about your inbox" autocomplete="off" required>
        <button type="submit" class="button button-primary">Ask</button>
    </form>
</aside>
