<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\Request;

trait QueryParameterTrait
{
    /**
     * Returns a raw query string parameter, scalar or array (e.g. ?topic=1 or ?topic[]=1&topic[]=2), or null.
     *
     * Replaces the deprecated Request::get(). $request->query->get() is not used because it rejects array values,
     * which most list filters accept.
     */
    private function queryParam(Request $request, string $key): mixed
    {
        return $request->query->all()[$key] ?? null;
    }
}
