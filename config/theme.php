<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Accent Themes
    |--------------------------------------------------------------------------
    | Every static accent maps the indigo ramp in resources/css/app.css. The
    | brand accent is generated at runtime from brand.custom_color when set.
    */

    'accents' => [
        'default' => ['label' => 'Default', 'swatch' => '#4f46e5'],
        'violet' => ['label' => 'Violet', 'swatch' => '#7c3aed'],
        'sky' => ['label' => 'Sky', 'swatch' => '#0284c7'],
        'teal' => ['label' => 'Teal', 'swatch' => '#0d9488'],
        'slate' => ['label' => 'Graphite', 'swatch' => '#475569'],
        'light-green' => ['label' => 'Light Green', 'swatch' => '#61e294'],
    ],

    'brand_accent' => 'brand',

    'themes' => ['light', 'dark', 'system'],

    /*
    |--------------------------------------------------------------------------
    | Login screen logo sizes
    |--------------------------------------------------------------------------
    | Fixed steps for the login logo setting. Heights are applied by the
    | .login-logo[data-logo-size] rules in resources/css/app.css and scale
    | per breakpoint (mobile, >=640px tablet, >=1024px desktop).
    */

    'login_logo_sizes' => [
        'small' => ['label' => 'Small'],
        'medium' => ['label' => 'Medium'],
        'large' => ['label' => 'Large'],
        'xl' => ['label' => 'Extra large'],
    ],

    'densities' => [
        'compact' => ['label' => 'Compact', 'cell_padding_y' => '0.35rem', 'row_height' => '2.25rem'],
        'comfortable' => ['label' => 'Comfortable', 'cell_padding_y' => '0.75rem', 'row_height' => '3rem'],
        'spacious' => ['label' => 'Spacious', 'cell_padding_y' => '1rem', 'row_height' => '3.75rem'],
    ],

    'fonts' => [
        'sans' => [
            'label' => 'Sans',
            'stack' => "'Instrument Sans', ui-sans-serif, system-ui, sans-serif, 'Apple Color Emoji', 'Segoe UI Emoji', 'Segoe UI Symbol', 'Noto Color Emoji'",
        ],
        'serif' => [
            'label' => 'Serif',
            'stack' => "Georgia, Cambria, 'Times New Roman', Times, serif",
        ],
        'mono' => [
            'label' => 'Monospace',
            'stack' => "ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, 'Liberation Mono', monospace",
        ],
        'rounded' => [
            'label' => 'Rounded',
            'stack' => "ui-rounded, 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif",
        ],
    ],

    'preferences' => [
        'defaults' => [
            'theme' => 'system',
            'accent' => 'default',
            'text_sizes' => [
                'all' => 100,
                'button' => 100,
                'input' => 100,
                'table' => 100,
            ],
            'density' => 'comfortable',
            'font_family' => 'sans',
            'sidebar_collapsed' => false,
            'landing_route' => 'view.Home.php',
            'locale' => 'en',
            'timezone' => 'UTC',
            'date_format' => 'Y-m-d',
            'reduce_motion' => false,
            'high_contrast' => false,
            'table_per_page' => 20,
            'table_columns' => [],
            'dashboard_widgets' => [],
        ],
        'text_size_min' => 80,
        'text_size_max' => 150,
        'text_size_step' => 5,
        'per_page_options' => [20, 40, 60],
        'locales' => ['en'],
        'date_formats' => ['Y-m-d', 'd/m/Y', 'm/d/Y', 'M j, Y', 'd M Y'],
        'timezones' => [
            'UTC',
            'Asia/Manila',
            'Asia/Tokyo',
            'Asia/Singapore',
            'Europe/London',
            'Europe/Paris',
            'America/New_York',
            'America/Chicago',
            'America/Los_Angeles',
            'Australia/Sydney',
        ],
        'landing_routes' => [
            'view.Home.php',
            'profile',
            'notifications.index',
            'notifications.settings',
        ],
    ],

    'uploads' => [
        'max_kb' => 2048,
        'max_dimension' => 4000,
        'min_dimension' => 16,
        'mimes' => ['png', 'jpg', 'jpeg', 'webp'],
        'portal_video_max_kb' => 20480,
        'portal_slides_max' => 10,
    ],

    'portal_slide_transitions' => [
        'fade' => ['label' => 'Fade'],
        'slide' => ['label' => 'Slide'],
        'zoom' => ['label' => 'Zoom'],
        'kenburns' => ['label' => 'Ken Burns'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Application Settings Defaults
    |--------------------------------------------------------------------------
    | Every allowed app_settings key and its default. Unknown keys are rejected.
    */

    'settings' => [
        'brand.name' => null,
        'brand.logo_light' => null,
        'brand.logo_dark' => null,
        'brand.favicon' => null,
        'brand.default_accent' => 'default',
        'brand.custom_color' => null,
        'portal.background' => null,
        'portal.slides' => [],
        'portal.slide_transition' => 'fade',
        'login.welcome_text' => null,
        'login.logo_size' => 'medium',
        'footer.text' => null,
        'footer.copyright' => null,
        'support.url' => null,
        'policy.allow_customization' => true,
        'policy.forced_theme' => null,
        'policy.allowed_accents' => null,
        'policy.font_size_min' => 80,
        'policy.font_size_max' => 150,
        'policy.default_theme_per_role' => [],
        'layout.menu_items' => [],
        'layout.dashboard_widgets' => [],
        'layout.sidebar_collapse_labels' => false,
        'layout.table_columns' => [],
        'operations.session_timeout_minutes' => 120,
        'operations.idle_warning_seconds' => 60,
        'operations.password_min_length' => 12,
        'operations.password_require_mixed_case' => true,
        'operations.password_require_number' => true,
        'operations.password_require_symbol' => true,
        'operations.maintenance_message' => null,
    ],

    'menu_items' => [
        'home' => ['label' => 'Home', 'default_visible' => true, 'default_order' => 10],
        'profile' => ['label' => 'Profile', 'default_visible' => true, 'default_order' => 20],
        'users' => ['label' => 'Users', 'default_visible' => true, 'default_order' => 30],
        'user_access' => ['label' => 'User Access', 'default_visible' => true, 'default_order' => 40],
        'role_access' => ['label' => 'Role Access', 'default_visible' => true, 'default_order' => 50],
        'notifications' => ['label' => 'Notification center', 'default_visible' => true, 'default_order' => 60],
        'notification_announcements' => ['label' => 'Announcements', 'default_visible' => true, 'default_order' => 70],
        'audit_logs' => ['label' => 'Audit Logs', 'default_visible' => true, 'default_order' => 80],
    ],

    'dashboard_widgets' => [
        'kpi_users' => ['label' => 'KPI: Users', 'default_visible' => true, 'default_order' => 5],
        'kpi_notifications' => ['label' => 'KPI: Notifications today', 'default_visible' => true, 'default_order' => 6],
        'kpi_systems' => ['label' => 'KPI: Systems access', 'default_visible' => true, 'default_order' => 7],
        'levels' => ['label' => 'Your levels', 'default_visible' => true, 'default_order' => 10],
        'role' => ['label' => 'Role preset', 'default_visible' => true, 'default_order' => 20],
        'administration' => ['label' => 'Administration', 'default_visible' => true, 'default_order' => 30],
    ],

    'brand' => [
        // Target OKLCH lightness per ramp step; the user hex anchors the
        // closest step and the rest of the curve shifts around it.
        'lightness' => [
            50 => 0.977,
            100 => 0.936,
            200 => 0.885,
            300 => 0.827,
            400 => 0.769,
            500 => 0.716,
            600 => 0.620,
            700 => 0.530,
            800 => 0.445,
            900 => 0.375,
            950 => 0.270,
        ],
        'chroma' => [
            50 => 0.12,
            100 => 0.24,
            200 => 0.40,
            300 => 0.58,
            400 => 0.76,
            500 => 0.90,
            600 => 1.00,
            700 => 1.00,
            800 => 0.92,
            900 => 0.80,
            950 => 0.62,
        ],
        'min_contrast' => 4.5,
        'status_hues' => [
            'red' => 29.0,
            'amber' => 70.0,
            'emerald' => 162.0,
        ],
        'status_hue_tolerance' => 25.0,
    ],

];
