<?php

namespace App\Http\Controllers;

use App\Support\FestiveTheme;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Handles saving the live festive theme choice from the admin dropdown.
 *
 * Suggested routes (routes/web.php):
 *
 *   use App\Http\Controllers\FestiveThemeController;
 *
 *   Route::get('/festive-theme/status', [FestiveThemeController::class, 'status'])
 *       ->name('festive-theme.status');
 *
 *   Route::post('/festive-theme', [FestiveThemeController::class, 'update'])
 *       ->middleware('auth')
 *       ->name('festive-theme.update');
 */
class FestiveThemeController extends Controller
{
    /**
     * Save the live site-wide theme mode ('auto' or one of the 7 themes).
     */
    public function update(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        // Adjust this check in FestiveTheme::canManage() if your app uses a
        // different admin check (e.g., is_admin, Spatie roles, or a Gate).
        if (!$user || !FestiveTheme::canManage($user)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Forbidden. Admin access required.'], 403);
            }
            abort(403, 'Admin access required to update the live festive theme.');
        }

        $allowedModes = array_merge(['auto'], array_keys(FestiveTheme::allThemes()));

        $validated = $request->validate([
            'mode' => ['required', 'string', Rule::in($allowedModes)],
        ]);

        $saved = FestiveTheme::saveMode($validated['mode'], $user);
        $resolved = FestiveTheme::resolve();

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $validated['mode'] === 'auto'
                    ? 'Live theme set to Auto (follows actual calendar timeline).'
                    : 'Live theme updated to ' . ($resolved['active']['label'] ?? $validated['mode']) . '.',
                'saved' => $saved,
                'resolved' => $resolved,
            ]);
        }

        return back()->with(
            'status',
            $validated['mode'] === 'auto'
                ? 'Festive theme set to Auto (actual timeline).'
                : 'Festive theme updated to ' . ($resolved['active']['label'] ?? $validated['mode']) . '.'
        );
    }

    /**
     * Return the current resolved timeline & active festive theme as JSON.
     */
    public function status(): JsonResponse
    {
        return response()->json(FestiveTheme::resolve());
    }
}
