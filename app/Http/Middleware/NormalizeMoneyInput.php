<?php

namespace App\Http\Middleware;

use App\Support\Money;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class NormalizeMoneyInput
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            $request->merge($this->walk($request->input()));
        }

        return $next($request);
    }

    private function walk(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = $this->walk($value);
            } elseif (is_string($key) && in_array($key, Money::FIELDS, true)) {
                $data[$key] = Money::parse($value);
            }
        }

        return $data;
    }
}