<?php

namespace App\Http\Controllers;

use App\Services\ThemeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ThemePreferenceController extends Controller
{
    public function __construct(
        protected ThemeService $themeService
    ) {}

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'theme' => ['required', 'string', Rule::in(ThemeService::VALID_MODES)],
        ]);

        $saved = $this->themeService->setUserPreference($request->user(), $validated['theme']);

        return response()->json([
            'success' => true,
            'theme' => $saved,
        ]);
    }
}
