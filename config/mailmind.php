<?php

return [

    /*
    | Accounts listed here are approved as soon as they sign up and can open
    | the admin page. Matching is case insensitive.
    */
    'admin_emails' => array_values(array_filter(array_map(
        fn (string $email) => strtolower(trim($email)),
        explode(',', (string) env('ADMIN_EMAILS', ''))
    ))),

    'sync' => [
        'cap_per_run' => (int) env('MAILMIND_SYNC_CAP', 200),
        'list_page_size' => 500,
        'max_list_pages' => 20,
        'fetch_concurrency' => 10,
    ],

    'delete_limit' => (int) env('MAILMIND_DELETE_LIMIT', 200),

    'ai' => [
        'analyse_per_sync' => (int) env('MAILMIND_AI_ANALYSE_PER_SYNC', 15),
        'body_characters' => (int) env('MAILMIND_AI_BODY_CHARS', 1500),
        'fallback_priority_score' => 40,
        // Stop starting new summaries after this many seconds, so a slow provider cannot stall a sync.
        'time_budget_seconds' => 90,
    ],

    'assistant' => [
        'candidate_limit' => (int) env('MAILMIND_ASSISTANT_CANDIDATES', 15),
    ],

];
