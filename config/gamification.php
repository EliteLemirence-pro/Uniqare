<?php

return [
    /*
    |--------------------------------------------------------------------------
    | User Points Column & Timezone
    |--------------------------------------------------------------------------
    | Change 'points_column' if your users table uses a different column name
    | (for example 'points' or 'reward_points') so vitals check-ins, pharmacy
    | rewards, mini-games, and the Avatar Shop share one live balance.
    */
    'points_column' => 'wellness_points',
    'timezone' => 'Asia/Kuala_Lumpur',

    /*
    |--------------------------------------------------------------------------
    | Avatar Skin Tone Defaults
    |--------------------------------------------------------------------------
    */
    'default_skin_tone' => '#e2b491',
    'default_outfit' => 'classic-teal',

    /*
    |--------------------------------------------------------------------------
    | Avatar Slots & Catalog (12 items matching Figma: 06 · Profile & avatars)
    |--------------------------------------------------------------------------
    | Prices marked (exact) match visible Figma confirmation/shortfall math.
    | Other prices can be freely adjusted here without touching views or logic.
    */
    'avatar_slots' => [
        'outfit' => 'Outfits',
        'headwear' => 'Headwear',
        'eyewear' => 'Eyewear',
        'back' => 'Back items',
    ],

    'avatar_items' => [
        // --- OUTFITS (5) ---
        [
            'slug' => 'classic-teal',
            'name' => 'Classic Teal',
            'slot' => 'outfit',
            'description' => 'A teal tee, charcoal pants, and white sneakers.',
            'price' => 0,
            'starter' => true,
        ],
        [
            'slug' => 'street-hoodie',
            'name' => 'Street Hoodie',
            'slot' => 'outfit',
            'description' => 'A navy hoodie and dark joggers.',
            'price' => 0,
            'starter' => true,
        ],
        [
            'slug' => 'peach-bloom',
            'name' => 'Peach Bloom',
            'slot' => 'outfit',
            'description' => 'A peach bomber jacket with berry cargos.',
            'price' => 100, // exact from Figma Confirm screen (240 - 100 = 140)
            'starter' => false,
        ],
        [
            'slug' => 'starlight-orbit',
            'name' => 'Starlight Orbit',
            'slot' => 'outfit',
            'description' => 'A violet star-print suit and lilac sneakers.',
            'price' => 160,
            'starter' => false,
        ],
        [
            'slug' => 'midnight-aurora',
            'name' => 'Midnight Aurora',
            'slot' => 'outfit',
            'description' => 'A midnight tracksuit with mint piping.',
            'price' => 300, // exact from Figma ("Need 60 more points" at 240 pts)
            'starter' => false,
        ],

        // --- HEADWEAR (3) ---
        [
            'slug' => 'field-cap',
            'name' => 'Field Cap',
            'slot' => 'headwear',
            'description' => 'An evergreen cap with a flat brim.',
            'price' => 0,
            'starter' => true,
        ],
        [
            'slug' => 'sunset-beanie',
            'name' => 'Sunset Beanie',
            'slot' => 'headwear',
            'description' => 'A rust-orange knit hat with a pom-pom.',
            'price' => 60,
            'starter' => false,
        ],
        [
            'slug' => 'orbit-headphones',
            'name' => 'Orbit Headphones',
            'slot' => 'headwear',
            'description' => 'Violet over-ear headphones.',
            'price' => 110,
            'starter' => false,
        ],

        // --- EYEWEAR (2) ---
        [
            'slug' => 'round-glasses',
            'name' => 'Round Glasses',
            'slot' => 'eyewear',
            'description' => 'Lightweight frames with clear blue lenses.',
            'price' => 0,
            'starter' => true,
        ],
        [
            'slug' => 'neon-visor',
            'name' => 'Neon Visor',
            'slot' => 'eyewear',
            'description' => 'A wide mint-tinted visor.',
            'price' => 80,
            'starter' => false,
        ],

        // --- BACK ITEMS (2) ---
        [
            'slug' => 'daypack',
            'name' => 'Daypack',
            'slot' => 'back',
            'description' => 'A golden backpack with wide shoulder straps.',
            'price' => 80,
            'starter' => false,
        ],
        [
            'slug' => 'pixel-wings',
            'name' => 'Pixel Wings',
            'slot' => 'back',
            'description' => 'Stepped ice-blue wings that sit at the shoulders.',
            'price' => 180,
            'starter' => false,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Mini-Games (3 games matching Figma: 08 · Wellness rewards)
    |--------------------------------------------------------------------------
    */
    'games' => [
        'garden-match' => [
            'slug' => 'garden-match',
            'title' => 'Garden Match',
            'tag' => 'Recovery',
            'tag_tone' => 'teal',
            'description' => 'Find three matching pairs in a garden of hidden tiles.',
            'points' => 20,
        ],
        'trail-sequence' => [
            'slug' => 'trail-sequence',
            'title' => 'Trail Sequence',
            'tag' => 'Focus',
            'tag_tone' => 'sky',
            'description' => 'Remember a sequence of trail markers and repeat it in order.',
            'points' => 40,
        ],
        'wellness-quiz' => [
            'slug' => 'wellness-quiz',
            'title' => 'Wellness Quiz',
            'tag' => 'Consistency',
            'tag_tone' => 'amber',
            'description' => 'Answer three quick questions about everyday wellness habits.',
            'points' => 25,
        ],
    ],

    'quiz_questions' => [
        [
            'question' => 'What can help you remember to take a short screen break?',
            'options' => [
                'Set a reminder',
                'Turn up screen brightness',
                'Open another app',
            ],
            'answer_index' => 0,
        ],
        [
            'question' => 'Which simple habit best supports steady hydration through the day?',
            'options' => [
                'Wait until you feel very dizzy',
                'Keep a water bottle within reach',
                'Replace all water with sugary drinks',
            ],
            'answer_index' => 1,
        ],
        [
            'question' => 'What is a helpful wind-down step before sleep?',
            'options' => [
                'Dim screens and keep a steady bedtime',
                'Drink double espresso at 11 PM',
                'Scroll bright news feeds in bed',
            ],
            'answer_index' => 0,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Daily & Weekly Missions (matching Figma: 08 · Wellness rewards)
    |--------------------------------------------------------------------------
    */
    'missions' => [
        'daily_checkin' => [
            'slug' => 'daily_checkin',
            'period' => 'daily',
            'title' => 'Morning check-in',
            'description' => 'Take a moment to check in with your day.',
            'points' => 25,
            'target' => 1,
        ],
        'daily_game' => [
            'slug' => 'daily_game',
            'period' => 'daily',
            'title' => 'Play a mini-game',
            'description' => 'Finish any game today.',
            'points' => 20,
            'target' => 1,
        ],
        'weekly_three_days' => [
            'slug' => 'weekly_three_days',
            'period' => 'weekly',
            'title' => 'Three active days',
            'description' => 'Complete a game on three different days this week.',
            'points' => 60,
            'target' => 3,
        ],
        'weekly_all_games' => [
            'slug' => 'weekly_all_games',
            'period' => 'weekly',
            'title' => 'Explore all three games',
            'description' => 'Complete each of the three games this week.',
            'points' => 40,
            'target' => 3,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Gift Shop Demo Vouchers (matching Figma: 08 · Wellness rewards)
    |--------------------------------------------------------------------------
    */
    'gifts' => [
        'smoothie-voucher' => [
            'slug' => 'smoothie-voucher',
            'title' => 'Smoothie voucher',
            'description' => 'A sample RM10 café voucher.',
            'points' => 150, // exact from Figma Confirm screen (240 - 150 = 90)
        ],
        'sleep-soundscape-pass' => [
            'slug' => 'sleep-soundscape-pass',
            'title' => 'Sleep soundscape pass',
            'description' => 'A sample pass for a pack of calming tracks.',
            'points' => 250,
        ],
        'studio-day-pass' => [
            'slug' => 'studio-day-pass',
            'title' => 'Studio day pass',
            'description' => 'A sample voucher for a wellness class.',
            'points' => 400,
        ],
    ],
];
