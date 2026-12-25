<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Default Mode
    |--------------------------------------------------------------------------
    | 'auto' follows the actual calendar timeline defined in `auto_windows`.
    | Admins can temporarily override the live site theme via the admin
    | dropdown (saved to storage/app/festive_theme.json), or leave it on
    | 'auto' so themes switch automatically throughout the year.
    */
    'default_mode' => 'auto',

    /*
    |--------------------------------------------------------------------------
    | Timeline Timezone & Storage Path
    |--------------------------------------------------------------------------
    */
    'timezone' => env('FESTIVE_THEME_TIMEZONE', 'Asia/Kuala_Lumpur'),
    'storage_path' => storage_path('app/festive_theme.json'),

    /*
    |--------------------------------------------------------------------------
    | Demo Button Settings
    |--------------------------------------------------------------------------
    | Shows a compact "Demo" button in the bottom-right dock so anyone
    | (or only admins) can preview all 7 themes or simulate any calendar date
    | locally in their browser without affecting live visitors.
    |
    | visibility: 'all' | 'admin'
    */
    'demo' => [
        'enabled' => env('FESTIVE_DEMO_BUTTON', true),
        'visibility' => env('FESTIVE_DEMO_VISIBILITY', 'all'),
        'allow_date_preview' => true,
        'query_param' => 'theme_preview',
        'date_query_param' => 'date_preview',
    ],

    /*
    |--------------------------------------------------------------------------
    | Admin Check Hint
    |--------------------------------------------------------------------------
    | Used by FestiveTheme::canManage() and FestiveThemeController.
    | Defaults to `$user->role === 'admin'`. Adjust in FestiveTheme.php if
    | your app uses a different check (e.g., is_admin, Spatie roles, Gates).
    */
    'admin_role_field' => 'role',
    'admin_role_value' => 'admin',

    /*
    |--------------------------------------------------------------------------
    | Overlap Priority Order (for 'auto' mode)
    |--------------------------------------------------------------------------
    | When two festival windows overlap (for example, Chinese New Year and
    | the start of Ramadhan in 2026 & 2027), the theme listed earlier wins.
    */
    'auto_priority' => [
        'cny',
        'raya',
        'ramadhan',
        'merdeka',
        'deepavali',
        'christmas',
    ],

    /*
    |--------------------------------------------------------------------------
    | Auto Timeline Windows
    |--------------------------------------------------------------------------
    | Supports two formats:
    |   1. Fixed annual dates: 'MM-DD' => e.g. '08-15' to '09-16'
    |      (automatically repeats every year, supports year-wrap like 12-20..01-05)
    |   2. Exact year ranges:  'YYYY-MM-DD' => e.g. '2026-02-07' to '2026-02-21'
    |
    | Fixed-date windows are pre-set for Hari Merdeka and Christmas.
    | Pre-filled 2026-2027 ranges for CNY, Ramadhan, Hari Raya, and Deepavali
    | are approximate — verify and update exact annual YYYY-MM-DD dates from
    | the official Malaysian calendar (Kabinet / JPM), especially moon-sighted
    | Islamic dates (Ramadhan & Hari Raya Aidilfitri).
    */
    'auto_windows' => [
        'cny' => [
            // 2026: CNY Day 1 ~ Feb 17 (runs through early CNY; Ramadhan takes over after)
            ['start' => '2026-02-07', 'end' => '2026-02-22', 'label' => 'CNY 2026'],
            // 2027: CNY Day 1 ~ Feb 6
            ['start' => '2027-01-27', 'end' => '2027-02-12', 'label' => 'CNY 2027'],
        ],

        'ramadhan' => [
            // 2026: Ramadhan ~ Feb 19 – Mar 19 (verify official Penyimpan Mohor Besar Raja-Raja date)
            ['start' => '2026-02-19', 'end' => '2026-03-19', 'label' => 'Ramadhan 2026'],
            // 2027: Ramadhan ~ Feb 8 – Mar 9
            ['start' => '2027-02-08', 'end' => '2027-03-09', 'label' => 'Ramadhan 2027'],
        ],

        'raya' => [
            // 2026: Hari Raya Aidilfitri ~ Mar 20/21
            ['start' => '2026-03-20', 'end' => '2026-04-12', 'label' => 'Hari Raya 2026'],
            // 2027: Hari Raya Aidilfitri ~ Mar 10/11
            ['start' => '2027-03-10', 'end' => '2027-04-02', 'label' => 'Hari Raya 2027'],
        ],

        'merdeka' => [
            // Fixed annual window covering Hari Kebangsaan (Aug 31) through Malaysia Day (Sep 16)
            ['start' => '08-15', 'end' => '09-16', 'label' => 'Merdeka & Malaysia Day'],
        ],

        'deepavali' => [
            // 2026: Deepavali ~ Nov 8
            ['start' => '2026-10-29', 'end' => '2026-11-15', 'label' => 'Deepavali 2026'],
            // 2027: Deepavali ~ Oct 28/29
            ['start' => '2027-10-19', 'end' => '2027-11-05', 'label' => 'Deepavali 2027'],
        ],

        'christmas' => [
            // Fixed annual window
            ['start' => '12-15', 'end' => '12-31', 'label' => 'Christmas Season'],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Theme Registry (7 Themes Total)
    |--------------------------------------------------------------------------
    */
    'themes' => [
        'none' => [
            'key' => 'none',
            'label' => 'Default (Off)',
            'short_label' => 'Default',
            'icon' => '○',
            'greeting' => '',
            'song_title' => 'No festive track',
            'flyby_label' => 'None',
            'accent' => '#475569',
            'accent_soft' => '#f1f5f9',
        ],
        'cny' => [
            'key' => 'cny',
            'label' => 'Chinese New Year',
            'short_label' => 'CNY',
            'icon' => '🏮',
            'greeting' => 'Gong Xi Fa Cai · Happy Chinese New Year',
            'song_title' => 'Gong Xi Motif',
            'flyby_label' => 'Lanterns & Ingots',
            'accent' => '#c81e1e',
            'accent_soft' => '#fef2f2',
        ],
        'ramadhan' => [
            'key' => 'ramadhan',
            'label' => 'Ramadhan',
            'short_label' => 'Ramadhan',
            'icon' => '🌙',
            'greeting' => 'Ramadhan Kareem',
            'song_title' => 'Serene Crescent Chime',
            'flyby_label' => 'Crescent & Stars',
            'accent' => '#1e3a8a',
            'accent_soft' => '#eff6ff',
        ],
        'raya' => [
            'key' => 'raya',
            'label' => 'Hari Raya Aidilfitri',
            'short_label' => 'Hari Raya',
            'icon' => '✨',
            'greeting' => 'Selamat Hari Raya · Maaf Zahir & Batin',
            'song_title' => 'Raya Melody Motif',
            'flyby_label' => 'Ketupat & Pelita',
            'accent' => '#047857',
            'accent_soft' => '#ecfdf5',
        ],
        'merdeka' => [
            'key' => 'merdeka',
            'label' => 'Hari Merdeka',
            'short_label' => 'Merdeka',
            'icon' => '🇲🇾',
            'greeting' => 'Selamat Hari Merdeka & Hari Malaysia',
            'song_title' => 'Merdeka March Motif',
            'flyby_label' => 'Patriotic Ribbon',
            'accent' => '#1d4ed8',
            'accent_soft' => '#eff6ff',
        ],
        'deepavali' => [
            'key' => 'deepavali',
            'label' => 'Deepavali',
            'short_label' => 'Deepavali',
            'icon' => '🪔',
            'greeting' => 'Happy Deepavali · Festival of Lights',
            'song_title' => 'Diya Bell Motif',
            'flyby_label' => 'Lotus & Diya Glow',
            'accent' => '#b45309',
            'accent_soft' => '#fffbeb',
        ],
        'christmas' => [
            'key' => 'christmas',
            'label' => 'Christmas',
            'short_label' => 'Christmas',
            'icon' => '🎄',
            'greeting' => 'Merry Christmas & Season’s Greetings',
            'song_title' => 'Jingle Bells Motif',
            'flyby_label' => 'Santa & Sleigh',
            'accent' => '#b91c1c',
            'accent_soft' => '#fef2f2',
        ],
    ],
];
