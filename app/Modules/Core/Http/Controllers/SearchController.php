<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Core\Services\ModuleRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Command palette (Ctrl+K): pages the user may open plus matching records.
 * Modules add record search providers to $providers as they are built.
 */
class SearchController extends Controller
{
    public function __invoke(Request $request, ModuleRegistry $modules): JsonResponse
    {
        $user = $request->user();
        $term = trim((string) $request->query('q', ''));
        $results = [];

        if (mb_strlen($term) >= 2 && $user instanceof User && $user->can('users.view')) {
            $results = User::query()
                ->where(fn ($q) => $q->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%"))
                ->limit(5)->get(['id', 'name', 'email'])
                ->map(fn (User $u): array => [
                    'label' => $u->name,
                    'group' => __('Staff Users'),
                    'hint' => $u->email,
                    'url' => route('users.edit', $u),
                    'icon' => 'person',
                ])->all();
        }

        return response()->json([
            'pages' => $user instanceof User ? $modules->commandEntries($user) : [],
            'records' => $results,
        ]);
    }
}
