<?php

namespace App\Http\Controllers\Prototype;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateAccountSettingsRequest;
use App\Http\Requests\UpdateInterfaceLanguageRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Phase 2 Account settings, Language and Security screens (prototype).
 *
 * - Account settings live in the demo browser store; the server only
 *   validates them statelessly.
 * - The interface language is the existing session locale (the same one the
 *   top-bar language menu sets). "auto" forgets it so the browser language
 *   applies again. Phase 3 also saves it to user_preferences.ui_locale.
 * - Security is a visual preview: no password is accepted or stored.
 */
class SettingsController extends Controller
{
    public function account(): View
    {
        return view('app.settings.account');
    }

    public function validateAccount(UpdateAccountSettingsRequest $request): JsonResponse
    {
        return response()->json(['ok' => true, 'data' => $request->validated()]);
    }

    public function language(Request $request): View
    {
        return view('app.settings.language', [
            'preference' => $request->session()->get('locale', 'auto'),
        ]);
    }

    public function updateLanguage(UpdateInterfaceLanguageRequest $request): RedirectResponse
    {
        $choice = $request->validated('ui_locale');

        if ($choice === 'auto') {
            $request->session()->forget('locale');
        } else {
            $request->session()->put('locale', $choice);
        }

        return redirect()->route('app.settings.language')->with('status', 'language_saved');
    }

    public function security(): View
    {
        return view('app.settings.security');
    }
}
