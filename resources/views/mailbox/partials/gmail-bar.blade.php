@use('App\Enums\SyncRange')

@if (! $gmailAccount)
    <section class="gmail-bar gmail-bar-empty">
        <div>
            <strong>Connect your Gmail</strong>
            <p class="muted">MailMind reads your mail, summarises it and sorts it by priority. You can disconnect any time from your Google account.</p>
        </div>
        <a href="{{ route('gmail.connect') }}" class="button button-primary">Connect Gmail</a>
    </section>
@else
    <section class="gmail-bar">
        <div class="gmail-bar-account">
            <strong>{{ $gmailAccount->google_email }}</strong>
            <span class="muted">
                @if ($gmailAccount->last_synced_at)
                    Last synced {{ $gmailAccount->last_synced_at->diffForHumans() }}
                @else
                    Not synced yet
                @endif
            </span>
        </div>

        <div @class(['reconnect-banner', 'hidden' => ! $gmailAccount->needs_reconnect]) id="reconnect-banner">
            <span>Google access has expired or was revoked.</span>
            <a href="{{ route('gmail.connect') }}" class="button button-primary button-small">Reconnect Gmail</a>
        </div>

        <form class="sync-form" id="sync-form" method="POST" action="{{ route('sync') }}">
            @csrf
            <label for="sync-range" class="muted">Range</label>
            <select id="sync-range" name="range">
                @foreach ($syncRanges as $range)
                    <option value="{{ $range->value }}" @selected($range === SyncRange::OneMonth)>{{ $range->label() }}</option>
                @endforeach
            </select>
            <button type="submit" class="button button-primary" id="sync-button">Sync</button>
        </form>
    </section>
    <p class="sync-status hidden" id="sync-status" role="status"></p>
@endif
