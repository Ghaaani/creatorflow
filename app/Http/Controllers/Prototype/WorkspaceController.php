<?php

namespace App\Http\Controllers\Prototype;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

/**
 * Phase 2 "My creations" and "History" (interactive prototype).
 *
 * Page shells only: creations and activity live in demo browser stores
 * (resources/js/creation-store.js, activity-store.js) seeded from
 * App\Support\Demo\DemoCreations and embedded in every workspace page.
 * Phase 3: Creation / ActivityEvent models, policies and real persistence.
 */
class WorkspaceController extends Controller
{
    public function creations(): View
    {
        return view('app.creations.index');
    }

    public function creation(string $creation): View
    {
        return view('app.creations.show', ['creationId' => $creation]);
    }

    public function history(): View
    {
        return view('app.history');
    }
}
