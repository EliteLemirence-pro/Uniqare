<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\File;

class FestiveTheme
{
    /**
     * Resolve the active festive theme with full metadata.
     *
     * Resolution priority:
     *   1. Query string preview: ?theme_preview=cny (or ?theme_preview=auto)
     *   2. Query string date simulation: ?date_preview=2026-08-31
     *   3. Saved admin selection in storage/app/festive_theme.json (unless 'auto')
     *   4. Actual calendar timeline check against config('festive_themes.auto_windows')
     *   5. Fallback to 'none'
     */
    public static function resolve(): array
    {
        $themes = self::allThemes();
        $tz = config('festive_themes.timezone', 'Asia/Kuala_Lumpur');
        $now = CarbonImmutable::now($tz);

        $savedMode = self::getSavedMode();
        $timelineTheme = self::resolveByDate($now);
        $nextWindow = self::getNextWindow($now);

        $queryParam = (string) config('festive_themes.demo.query_param', 'theme_preview');
        $dateParam = (string) config('festive_themes.demo.date_query_param', 'date_preview');
        $allowDatePreview = (bool) config('festive_themes.demo.allow_date_preview', true);

        $req = app()->bound('request') ? request() : null;
        $requestedTheme = $req ? strtolower(trim((string) $req->query($queryParam, ''))) : '';
        $requestedDate = ($req && $allowDatePreview) ? trim((string) $req->query($dateParam, '')) : '';

        $activeKey = 'none';
        $source = 'timeline';
        $isDemo = false;
        $previewDate = null;

        // 1. Optional ?theme_preview=... query string for demos
        if ($requestedTheme !== '') {
            if ($requestedTheme === 'auto' || $requestedTheme === 'live') {
                $activeKey = $timelineTheme;
                $source = 'timeline';
                $isDemo = false;
            } elseif (array_key_exists($requestedTheme, $themes)) {
                $activeKey = $requestedTheme;
                $source = 'query_demo';
                $isDemo = true;
            }
        }
        // 2. Optional ?date_preview=YYYY-MM-DD query string to test actual timeline rules
        elseif ($requestedDate !== '' && self::isValidDateString($requestedDate)) {
            $previewDate = CarbonImmutable::createFromFormat('Y-m-d', $requestedDate, $tz)->startOfDay();
            $activeKey = self::resolveByDate($previewDate);
            $source = 'date_demo';
            $isDemo = true;
        }
        // 3. Saved admin selection ('auto' falls through to actual timeline)
        elseif ($savedMode !== 'auto' && array_key_exists($savedMode, $themes)) {
            $activeKey = $savedMode;
            $source = 'admin_override';
        }
        // 4. Actual calendar timeline (default)
        else {
            $activeKey = $timelineTheme;
            $source = 'timeline';
        }

        return [
            'active_key' => $activeKey,
            'active' => $themes[$activeKey] ?? $themes['none'],
            'source' => $source,
            'is_demo' => $isDemo,
            'saved_mode' => $savedMode,
            'timeline_key' => $timelineTheme,
            'timeline_theme' => $themes[$timelineTheme] ?? $themes['none'],
            'today_iso' => $now->format('Y-m-d'),
            'today_label' => $now->format('D, d M Y'),
            'preview_date' => $previewDate ? $previewDate->format('Y-m-d') : null,
            'timezone' => $tz,
            'next_window' => $nextWindow,
        ];
    }

    /**
     * Quick helper to return just the active theme key.
     */
    public static function activeKey(): string
    {
        return self::resolve()['active_key'];
    }

    /**
     * Resolve the scheduled theme for a specific date using auto_windows.
     */
    public static function resolveByDate(?CarbonInterface $date = null): string
    {
        $tz = config('festive_themes.timezone', 'Asia/Kuala_Lumpur');
        $target = $date
            ? CarbonImmutable::instance($date)->setTimezone($tz)
            : CarbonImmutable::now($tz);

        $ymd = $target->format('Y-m-d');
        $md = $target->format('m-d');

        $windowsByTheme = config('festive_themes.auto_windows', []);
        $themes = self::allThemes();
        $priority = config('festive_themes.auto_priority', array_keys($windowsByTheme));

        // Ensure every configured window key is evaluated even if omitted from priority list
        foreach (array_keys($windowsByTheme) as $key) {
            if (!in_array($key, $priority, true)) {
                $priority[] = $key;
            }
        }

        foreach ($priority as $themeKey) {
            if (!isset($themes[$themeKey]) || empty($windowsByTheme[$themeKey])) {
                continue;
            }

            foreach ($windowsByTheme[$themeKey] as $window) {
                $start = trim((string) ($window['start'] ?? ''));
                $end = trim((string) ($window['end'] ?? ''));
                if ($start === '' || $end === '') {
                    continue;
                }

                if (self::matchesWindow($ymd, $md, $start, $end)) {
                    return $themeKey;
                }
            }
        }

        return 'none';
    }

    /**
     * Determine whether a date matches either an exact YYYY-MM-DD range
     * or a recurring MM-DD annual window (supports cross-year wrap).
     */
    public static function matchesWindow(string $ymd, string $md, string $start, string $end): bool
    {
        // Exact YYYY-MM-DD range
        if (strlen($start) === 10 && strlen($end) === 10) {
            return $ymd >= $start && $ymd <= $end;
        }

        // Fixed recurring MM-DD range
        if (strlen($start) === 5 && strlen($end) === 5) {
            if ($start <= $end) {
                return $md >= $start && $md <= $end;
            }

            // Year-wrap window (e.g., 12-20 to 01-05)
            return $md >= $start || $md <= $end;
        }

        return false;
    }

    /**
     * Find the next upcoming festive window after the given date.
     */
    public static function getNextWindow(?CarbonInterface $date = null): ?array
    {
        $tz = config('festive_themes.timezone', 'Asia/Kuala_Lumpur');
        $today = $date
            ? CarbonImmutable::instance($date)->setTimezone($tz)->startOfDay()
            : CarbonImmutable::now($tz)->startOfDay();

        $themes = self::allThemes();
        $windowsByTheme = config('festive_themes.auto_windows', []);
        $candidates = [];

        foreach ($windowsByTheme as $themeKey => $windows) {
            if (!isset($themes[$themeKey])) {
                continue;
            }
            foreach ($windows as $window) {
                $start = trim((string) ($window['start'] ?? ''));
                $end = trim((string) ($window['end'] ?? ''));
                if ($start === '' || $end === '') {
                    continue;
                }

                if (strlen($start) === 10) {
                    $startDate = CarbonImmutable::createFromFormat('Y-m-d', $start, $tz)->startOfDay();
                } elseif (strlen($start) === 5) {
                    $startDate = CarbonImmutable::createFromFormat('Y-m-d', $today->year . '-' . $start, $tz)->startOfDay();
                    if ($startDate->lte($today)) {
                        $startDate = $startDate->addYear();
                    }
                } else {
                    continue;
                }

                if ($startDate->gt($today)) {
                    $candidates[] = [
                        'theme_key' => $themeKey,
                        'label' => $themes[$themeKey]['label'],
                        'short_label' => $themes[$themeKey]['short_label'],
                        'icon' => $themes[$themeKey]['icon'],
                        'start' => $startDate->format('Y-m-d'),
                        'start_label' => $startDate->format('d M Y'),
                        'days_away' => (int) $today->diffInDays($startDate),
                    ];
                }
            }
        }

        if (empty($candidates)) {
            return null;
        }

        usort($candidates, fn (array $a, array $b) => strcmp($a['start'], $b['start']));

        return $candidates[0];
    }

    /**
     * Read saved admin mode from storage/app/festive_theme.json.
     * Defaults to 'auto' (actual calendar timeline) when missing or invalid.
     */
    public static function getSavedMode(): string
    {
        $default = (string) config('festive_themes.default_mode', 'auto');
        $path = self::storagePath();

        if (!File::exists($path)) {
            return $default;
        }

        $decoded = json_decode((string) File::get($path), true);
        if (!is_array($decoded) || empty($decoded['mode'])) {
            return $default;
        }

        $mode = strtolower(trim((string) $decoded['mode']));
        if ($mode === 'auto' || array_key_exists($mode, self::allThemes())) {
            return $mode;
        }

        return $default;
    }

    /**
     * Persist admin live theme choice ('auto' or one of the 7 theme keys).
     */
    public static function saveMode(string $mode, mixed $user = null): array
    {
        $mode = strtolower(trim($mode));
        if ($mode !== 'auto' && !array_key_exists($mode, self::allThemes())) {
            throw new \InvalidArgumentException("Invalid festive theme mode: {$mode}");
        }

        $tz = config('festive_themes.timezone', 'Asia/Kuala_Lumpur');
        $payload = [
            'mode' => $mode,
            'updated_by' => $user ? ($user->email ?? $user->name ?? $user->id ?? 'admin') : 'system',
            'updated_at' => CarbonImmutable::now($tz)->toIso8601String(),
        ];

        $path = self::storagePath();
        File::ensureDirectoryExists(dirname($path));
        File::put($path, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL, true);

        return $payload;
    }

    /**
     * Check whether the given user can change the live site-wide theme.
     * Adjust this method if your app uses a different admin check.
     */
    public static function canManage(mixed $user = null): bool
    {
        if (!$user) {
            return false;
        }

        $field = (string) config('festive_themes.admin_role_field', 'role');
        $expected = (string) config('festive_themes.admin_role_value', 'admin');

        return ($user->{$field} ?? null) === $expected;
    }

    /**
     * Check whether the Demo button should be shown to the current visitor.
     */
    public static function canShowDemoButton(mixed $user = null): bool
    {
        if (!config('festive_themes.demo.enabled', true)) {
            return false;
        }

        $visibility = (string) config('festive_themes.demo.visibility', 'all');
        if ($visibility === 'admin') {
            return self::canManage($user);
        }

        return true;
    }

    /**
     * Return all configured themes (all 7).
     */
    public static function allThemes(): array
    {
        return config('festive_themes.themes', []);
    }

    /**
     * Build the full data payload consumed by festive_overlay.blade.php.
     */
    public static function viewData(mixed $user = null): array
    {
        $resolved = self::resolve();
        $canManage = self::canManage($user);
        $showDemo = self::canShowDemoButton($user);

        return [
            'resolved' => $resolved,
            'themes' => self::allThemes(),
            'can_manage' => $canManage,
            'show_demo' => $showDemo,
            'allow_date_preview' => (bool) config('festive_themes.demo.allow_date_preview', true),
            'auto_windows' => config('festive_themes.auto_windows', []),
            'auto_priority' => config('festive_themes.auto_priority', []),
            'query_param' => (string) config('festive_themes.demo.query_param', 'theme_preview'),
            'date_query_param' => (string) config('festive_themes.demo.date_query_param', 'date_preview'),
        ];
    }

    protected static function storagePath(): string
    {
        return (string) config('festive_themes.storage_path', storage_path('app/festive_theme.json'));
    }

    protected static function isValidDateString(string $date): bool
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return false;
        }

        [$year, $month, $day] = array_map('intval', explode('-', $date));

        return checkdate($month, $day, $year);
    }
}
