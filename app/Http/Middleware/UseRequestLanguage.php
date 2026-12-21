<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Answers in Arabic (the default) or English, as the request's Accept-Language asks. The web app sends the
 * language picked on the site; content without English falls back to its Arabic.
 */
class UseRequestLanguage
{
    public const LANGUAGES = ['ar', 'en'];

    public function handle(Request $request, Closure $next): Response
    {
        $language = $request->hasHeader('Accept-Language') ? $request->getPreferredLanguage(self::LANGUAGES) : 'ar';
        app()->setLocale($language);

        $response = $next($request);
        $response->headers->set('Content-Language', $language);
        $response->setVary('Accept-Language', false);

        return $response;
    }
}
