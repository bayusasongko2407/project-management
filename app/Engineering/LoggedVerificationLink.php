<?php

namespace App\Engineering;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

final class LoggedVerificationLink
{
    public static function latestValid(string $log, string $origin): ?string
    {
        preg_match_all('~https?://[^\s<>"\'()\[\]]+/email/verify/[^\s<>"\'()\[\]]+~', $log, $matches);

        foreach (array_reverse($matches[0]) as $raw) {
            $link = html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $request = Request::create($link);

            if ($request->root() === rtrim($origin, '/')
                && preg_match('~\Aemail/verify/[^/]+/[a-f0-9]{40}\z~', $request->path())
                && URL::hasValidSignature($request)) {
                return $link;
            }
        }

        return null;
    }
}
