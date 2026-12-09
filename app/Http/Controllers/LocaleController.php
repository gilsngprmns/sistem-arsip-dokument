<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetApplicationLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LocaleController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'locale' => ['required', 'string', 'in:'.implode(',', SetApplicationLocale::SUPPORTED)],
        ]);

        $request->session()->put('locale', $validated['locale']);

        $referer = parse_url((string) $request->headers->get('referer', ''));
        if (! is_array($referer) || (isset($referer['host']) && $referer['host'] !== $request->getHost())) {
            return redirect()->route('home');
        }

        $path = $referer['path'] ?? '/';
        if (! str_starts_with($path, '/') || str_starts_with($path, '//')) {
            return redirect()->route('home');
        }
        $url = $path.(isset($referer['query']) ? '?'.$referer['query'] : '');

        return redirect()->to($url);
    }
}
