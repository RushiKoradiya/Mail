<?php

namespace App\Services\Mail;

use App\Models\Email;
use Illuminate\Http\Response;

/**
 * Serves mail HTML for the sandboxed iframe. The CSP sandbox directive keeps the
 * page script free and on an opaque origin even if the URL is opened directly.
 */
class HtmlMailResponder
{
    public function respond(Email $email, bool $allowRemoteImages): Response
    {
        $html = (string) $email->body?->body_html;

        abort_if($html === '', 404);

        // Remote images, stylesheets and fonts can all be used as tracking pixels,
        // so they stay blocked until the reader asks for them.
        $remote = $allowRemoteImages ? ' https:' : '';

        $policy = implode('; ', [
            'sandbox allow-popups allow-popups-to-escape-sandbox',
            "default-src 'none'",
            "img-src data: cid:{$remote}",
            "style-src 'unsafe-inline'{$remote}",
            "font-src data:{$remote}",
            "form-action 'none'",
            "frame-ancestors 'self'",
        ]);

        // Links should leave the frame in a new tab instead of loading inside it.
        $document = '<meta charset="utf-8"><base target="_blank">'.$html;

        return response($document, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Content-Security-Policy' => $policy,
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'no-referrer',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
