@php($level = $email->priorityLevel())
<li class="mail-row" data-email-id="{{ $email->id }}" data-category="{{ $email->category->value }}" data-replied="{{ $email->isReplied() ? '1' : '0' }}" data-detail-url="{{ route('emails.show', $email) }}">
    <label class="mail-row-check">
        <input type="checkbox" value="{{ $email->id }}" data-select-email aria-label="Select mail from {{ $email->senderLabel() }}">
    </label>
    <button type="button" class="mail-row-main" data-open-email>
        <span @class(['mail-row-score', 'score-'.($level?->value ?? 'none')]) title="{{ $level ? 'Priority score '.$email->priority_score.' of 100' : 'Not scored yet' }}">
            <span class="mail-row-score-value">{{ $email->priority_score ?? '' }}</span>
            <span class="mail-row-score-level">{{ $level?->label() ?? 'New' }}</span>
        </span>
        <span class="mail-row-text">
            <span class="mail-row-top">
                <span class="mail-row-sender">{{ $email->senderLabel() }}</span>
                <span class="mail-row-meta">
                    <span @class(['replied-icon', 'hidden' => ! $email->isReplied()]) title="Replied from MailMind" aria-label="Replied" data-replied-icon>
                        <svg viewBox="0 0 16 16" width="14" height="14" aria-hidden="true"><path d="M6 3 1 7.5 6 12V9c4 0 6.5 1 8.5 4-.6-4-2.8-7.4-8.5-8V3Z" fill="currentColor"/></svg>
                    </span>
                    <time datetime="{{ $email->received_at->toIso8601String() }}">{{ $email->listDateLabel() }}</time>
                </span>
            </span>
            <span class="mail-row-subject">{{ $email->subject ?: '(no subject)' }}</span>
            @if ($email->summary)
                <span class="mail-row-summary">{{ $email->summary }}</span>
            @else
                <span class="mail-row-summary is-snippet">{{ $email->snippet }}</span>
            @endif
        </span>
    </button>
</li>
