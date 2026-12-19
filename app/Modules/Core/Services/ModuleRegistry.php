<?php

namespace App\Modules\Core\Services;

use App\Models\User;
use Illuminate\Support\Facades\Route;

/**
 * Knows every module from config/modules.php, which ones are switched on,
 * their permissions and the sidebar navigation the current user may see.
 */
class ModuleRegistry
{
    public function __construct(private SettingsService $settings) {}

    /**
     * @return array<string, array<string, mixed>>
     */
    public function all(): array
    {
        return config('modules', []);
    }

    public function isEnabled(string $module): bool
    {
        $definition = $this->all()[$module] ?? null;

        if ($definition === null) {
            return false;
        }

        if (! ($definition['toggleable'] ?? true)) {
            return true;
        }

        return ! in_array($module, (array) $this->settings->get('modules.disabled', []), true);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function toggleable(): array
    {
        return array_filter($this->all(), fn (array $module): bool => (bool) ($module['toggleable'] ?? true));
    }

    /**
     * Every permission of every module, grouped by module key.
     *
     * @return array<string, array<string, string>>
     */
    public function permissionsByModule(): array
    {
        return collect($this->all())
            ->map(fn (array $module): array => $module['permissions'] ?? [])
            ->filter()
            ->all();
    }

    /**
     * @return list<string>
     */
    public function permissionNames(): array
    {
        return collect($this->permissionsByModule())->flatMap(fn (array $p): array => array_keys($p))->values()->all();
    }

    /**
     * Sidebar groups for the given user: enabled modules, permitted items, merged by group name.
     * Items flagged 'reseller' show only to reseller logins.
     *
     * @return list<array{group: string, items: list<array<string, mixed>>}>
     */
    public function navigationFor(?User $user): array
    {
        $groups = [];

        foreach ($this->all() as $key => $module) {
            if (! $this->isEnabled($key)) {
                continue;
            }

            foreach ($module['navigation'] ?? [] as $group) {
                $items = array_values(array_filter(
                    $group['items'],
                    fn (array $item): bool => Route::has($item['route'])
                        && (empty($item['permission']) || ($user?->can($item['permission']) ?? false))
                        && (empty($item['reseller']) || $user?->reseller_id !== null)
                ));

                if ($items === []) {
                    continue;
                }

                $name = $group['group'];
                $groups[$name] ??= ['group' => $name, 'order' => $group['order'] ?? 50, 'items' => []];
                $groups[$name]['items'] = array_merge($groups[$name]['items'], $items);
            }
        }

        $groups = collect($groups)->sortBy('order')->map(fn (array $g): array => [
            'group' => $g['group'],
            'items' => $g['items'],
        ])->values()->all();

        return $groups;
    }

    /**
     * Flat list of navigation entries for the command palette.
     *
     * @return list<array{label: string, group: string, url: string, icon: string}>
     */
    public function commandEntries(?User $user): array
    {
        $entries = [];

        foreach ($this->navigationFor($user) as $group) {
            foreach ($group['items'] as $item) {
                $entries[] = [
                    'label' => __($item['label']),
                    'label_en' => $item['label'],
                    'group' => __($group['group']),
                    'url' => route($item['route']),
                    'icon' => $item['icon'] ?? 'circle',
                ];
            }
        }

        return $entries;
    }
}
