<?php

namespace App\Http\Controllers\Prototype;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreatePostDraftRequest;
use App\Support\Demo\DesignPost;
use App\Support\Demo\WizardConfig;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Phase 2 creation wizard (interactive prototype).
 *
 * The wizard runs in the browser; its draft lives in sessionStorage and
 * photos never leave the device. The server only renders the page and
 * validates the brief statelessly. Phase 3 replaces the demo data with the
 * user's business profile/products and persists the brief.
 */
class CreateWizardController extends Controller
{
    public function show(Request $request): View
    {
        $config = WizardConfig::build($request);
        $previews = collect(WizardConfig::CATEGORY_SETS)->map(fn ($set) => DesignPost::set($set))->all();

        return view('app.create', [
            'config' => $config,
            'categories' => $config['categories'],
            'accountCategory' => $config['accountCategory'],
            'previews' => $previews,
        ]);
    }

    /** Stateless validation of the brief (no persistence, no files). */
    public function validateDraft(CreatePostDraftRequest $request): JsonResponse
    {
        return response()->json(['ok' => true, 'data' => $request->validated()]);
    }
}
