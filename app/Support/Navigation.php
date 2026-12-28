<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Route;

/** Builds the sidebar and breadcrumb from config/navigation.php for one person. */
class Navigation
{
    /**
     * @return list<array{type: string, label: string, icon: ?string, url?: string, active: bool, items?: list<array>}>
     */
    public function tree(User $user): array
    {
        $tree = [];
        foreach (config('navigation') as $entry) {
            if (isset($entry['group'])) {
                $items = array_values(array_filter(array_map(fn ($i) => $this->link($i, $user), $entry['items'])));
                if ($items) {
                    $tree[] = [
                        'type' => 'group',
                        'label' => $entry['group'],
                        'icon' => $entry['icon'] ?? null,
                        'items' => $items,
                        'active' => collect($items)->contains('active', true),
                    ];
                }
            } elseif ($link = $this->link($entry, $user)) {
                $tree[] = ['type' => 'link'] + $link;
            }
        }

        return $tree;
    }

    /** @return list<array> every link the person can open, in sidebar order */
    public function items(User $user): array
    {
        $out = [];
        foreach ($this->tree($user) as $entry) {
            array_push($out, ...($entry['type'] === 'group' ? $entry['items'] : [$entry]));
        }

        return $out;
    }

    /** @return list<string> for example ["Setup", "Branches"] */
    public function trail(User $user): array
    {
        foreach ($this->tree($user) as $entry) {
            if ($entry['type'] === 'link' && $entry['active']) {
                return [$entry['label']];
            }
            if ($entry['type'] === 'group') {
                foreach ($entry['items'] as $item) {
                    if ($item['active']) {
                        return [$entry['label'], $item['label']];
                    }
                }
            }
        }

        return [];
    }

    /** "admin.documents.index" with type sales_invoice is "documents.index.sales_invoice". */
    public static function pageKey(array $entry): string
    {
        return implode('.', array_merge([substr($entry['route'], strlen('admin.'))], array_values($entry['params'] ?? [])));
    }

    /** Permission module of a template screen, from the menu entry that opens it. */
    public function moduleForPage(string $page): ?string
    {
        foreach (config('navigation') as $entry) {
            foreach ($entry['items'] ?? [$entry] as $item) {
                if (isset($item['route']) && self::pageKey($item) === $page) {
                    return $item['module'];
                }
            }
        }

        // Reports listed on the reports page but not in the menu.
        return str_starts_with($page, 'reports.show.') ? 'reports' : null;
    }

    protected function link(array $entry, User $user): ?array
    {
        if (isset($entry['resource'])) {
            $module = config("admin.resources.{$entry['resource']}.module");
            $url = route('admin.resource.index', $entry['resource']);
            $active = request()->route('resource') === $entry['resource'];
        } else {
            $module = $entry['module'];
            $params = $entry['params'] ?? [];
            if (Route::has($entry['route'])) {
                $url = route($entry['route'], $params);
                $active = request()->routeIs($entry['match'] ?? $entry['route'])
                    && collect($params)->every(fn ($value, $key) => (string) (request()->route($key) ?? request()->query($key)) === (string) $value);
            } else {
                // Not built yet: the option opens its template screen.
                $page = self::pageKey($entry);
                $url = route('admin.page', $page);
                $active = request()->routeIs('admin.page') && request()->route('page') === $page;
            }
        }

        if (! $module || ! $user->canDo($module)) {
            return null;
        }

        return [
            'label' => $entry['label'],
            'icon' => $entry['icon'] ?? null,
            'url' => $url,
            'active' => $active,
            'badge' => $entry['badge'] ?? null,
        ];
    }
}
