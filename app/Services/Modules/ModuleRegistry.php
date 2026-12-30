<?php

namespace App\Services\Modules;

use App\Models\System;
use App\Models\User;
use App\Services\Authorization\Allow;
use App\Services\Authorization\PermissionResolver;
use Illuminate\Support\Facades\Route;

class ModuleRegistry
{
    /**
     * @var array<int, string>
     */
    private const ACCENTS = ['indigo', 'violet', 'sky', 'teal', 'slate', 'light-green'];

    public function __construct(
        private readonly PermissionResolver $permissions,
    ) {}

    /**
     * Resolve the enabled modules the user may access, sorted for display.
     *
     * @return array<int, array{
     *     key: string,
     *     name: string,
     *     description: string,
     *     url: string,
     *     external: bool,
     *     open_in_new_tab: bool,
     *     icon: ?string,
     *     initials: string,
     *     accent: string
     * }>
     */
    public function visibleFor(User $user): array
    {
        $modules = [];

        foreach ((array) config('modules.modules', []) as $key => $definition) {
            if (! is_array($definition) || ! (bool) ($definition['enabled'] ?? true)) {
                continue;
            }

            if (! $this->allows($user, $definition['access'] ?? null)) {
                continue;
            }

            $target = $this->resolveTarget($definition);

            if ($target === null) {
                continue;
            }

            $name = trim((string) ($definition['name'] ?? $key));
            $name = $name !== '' ? $name : (string) $key;
            $accent = $definition['accent'] ?? 'indigo';

            $modules[] = [
                'key' => (string) $key,
                'name' => $name,
                'description' => (string) ($definition['description'] ?? ''),
                'url' => $target['url'],
                'external' => $target['external'],
                'open_in_new_tab' => (bool) ($definition['open_in_new_tab'] ?? false),
                'icon' => is_string($definition['icon'] ?? null) && $definition['icon'] !== ''
                    ? $definition['icon']
                    : null,
                'initials' => $this->initials($definition, $name),
                'accent' => in_array($accent, self::ACCENTS, true) ? $accent : 'indigo',
                'order' => (int) ($definition['order'] ?? 100),
            ];
        }

        usort($modules, static fn (array $a, array $b): int => [$a['order'], $a['name'], $a['key']]
            <=> [$b['order'], $b['name'], $b['key']]);

        return array_map(static function (array $module): array {
            unset($module['order']);

            return $module;
        }, $modules);
    }

    private function allows(User $user, mixed $access): bool
    {
        if (! is_array($access)) {
            return false;
        }

        return match ($access['type'] ?? null) {
            'any' => true,
            'permission' => $this->allowsPermission($user, $access),
            'system' => $this->allowsSystem($user, $access),
            default => false,
        };
    }

    /**
     * @param  array<string, mixed>  $access
     */
    private function allowsPermission(User $user, array $access): bool
    {
        $table = trim((string) ($access['table'] ?? ''));

        if ($table === '') {
            return false;
        }

        $bit = $access['bit'] ?? 'view';
        $privilege = is_int($bit) ? $bit : Allow::getPrivilege((string) $bit);
        $allow = Allow::tryFrom($privilege);

        if ($allow === null) {
            return false;
        }

        return $this->permissions->allows($user, $table, $allow);
    }

    /**
     * @param  array<string, mixed>  $access
     */
    private function allowsSystem(User $user, array $access): bool
    {
        $systemCode = trim((string) ($access['system_code'] ?? ''));

        if ($systemCode === '') {
            return false;
        }

        if ($this->permissions->holdsAdminLevel($user)) {
            return true;
        }

        return System::query()
            ->where('system_code', $systemCode)
            ->whereIn('system_id', $user->levelAssignments()->select('system_id'))
            ->exists();
    }

    /**
     * @param  array<string, mixed>  $definition
     * @return array{url: string, external: bool}|null
     */
    private function resolveTarget(array $definition): ?array
    {
        $route = $definition['route'] ?? null;

        if (is_string($route) && $route !== '') {
            return Route::has($route)
                ? ['url' => route($route), 'external' => false]
                : null;
        }

        $url = $definition['url'] ?? null;

        if (! is_string($url) || $url === '') {
            return null;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        if (! in_array($scheme, ['http', 'https'], true) || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        return ['url' => $url, 'external' => true];
    }

    /**
     * @param  array<string, mixed>  $definition
     */
    private function initials(array $definition, string $name): string
    {
        $configured = trim((string) ($definition['initials'] ?? ''));

        if ($configured !== '') {
            return mb_strtoupper(mb_substr($configured, 0, 4));
        }

        $words = preg_split('/\s+/', $name) ?: [];
        $first = mb_substr((string) ($words[0] ?? $name), 0, 1);
        $second = mb_substr((string) ($words[1] ?? ''), 0, 1);

        return mb_strtoupper($first.$second) ?: 'M';
    }
}
