@extends('layouts.app')

@use('App\Enums\MailboxTab')
@use('Illuminate\Support\Str')

@section('title', $currentTab->label().' · MailMind')

@section('content')
    @include('mailbox.partials.gmail-bar')

    <div class="mailbox" id="mailbox">
        <nav class="mailbox-tabs" aria-label="Categories">
            @foreach ($tabs as $tab)
                <a href="{{ route('mailbox', array_filter(['tab' => $tab->value, 'sort' => $sortsByPriority ? 'priority' : null])) }}"
                   @class(['mailbox-tab', 'active' => $tab === $currentTab])>
                    <span>{{ $tab->label() }}</span>
                    <span class="mailbox-tab-count" data-tab-count="{{ $tab->value }}">{{ $tabCounts[$tab->value] ?? 0 }}</span>
                </a>
            @endforeach
        </nav>

        <section class="mailbox-list">
            <div class="mailbox-toolbar">
                <label class="mailbox-select-all">
                    <input type="checkbox" id="select-all" @disabled($emails->isEmpty()) aria-label="Select all mails on this page">
                </label>
                <button type="button" class="button button-danger button-small" id="delete-selected" data-delete-url="{{ route('emails.delete') }}" disabled>
                    Delete
                </button>
                <a href="{{ route('mailbox', array_filter(['tab' => $currentTab->value, 'sort' => $sortsByPriority ? null : 'priority'])) }}"
                   @class(['toggle', 'active' => $sortsByPriority])>
                    <span class="toggle-switch" aria-hidden="true"></span>
                    Highest priority first
                </a>
                <button type="button" class="button button-ghost button-small" id="open-assistant" aria-controls="assistant" aria-expanded="false">Ask MailMind</button>
                <span class="muted mailbox-total" data-mail-total="{{ $emails->total() }}">{{ $emails->total() }} {{ Str::plural('mail', $emails->total()) }}</span>
            </div>

            <p class="mailbox-notice hidden" id="mailbox-notice" role="status"></p>

            @if ($emails->isEmpty())
                <div class="empty-state">
                    @if (! $gmailAccount && ($tabCounts['all'] + $tabCounts['spam']) === 0)
                        <p>Connect Gmail above to see your mail here.</p>
                    @elseif ($currentTab === MailboxTab::Replied)
                        <p>Mails you reply to from MailMind will show up here.</p>
                    @else
                        <p>Nothing in {{ $currentTab->label() }} yet. Try a sync with a wider range.</p>
                    @endif
                </div>
            @else
                <div class="empty-state hidden" id="empty-after-delete">
                    <p>Everything on this page is gone. Pick another tab or go to the next page.</p>
                </div>

                <ul class="mail-rows">
                    @foreach ($emails as $email)
                        @include('mailbox.partials.mail-row', ['email' => $email])
                    @endforeach
                </ul>

                {{ $emails->links('components.pagination') }}
            @endif
        </section>

        @include('mailbox.partials.detail-pane')
    </div>

    @include('mailbox.partials.assistant')
    @include('mailbox.partials.confirm-dialog')
@endsection

@push('scripts')
    <script type="module" src="{{ asset('js/mailbox.js') }}"></script>
@endpush
