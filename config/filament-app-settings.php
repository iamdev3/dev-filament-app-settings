<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Sections
    |--------------------------------------------------------------------------
    | These sections are seeded automatically on first page load.
    | Set is_protected => true to prevent admins from deleting them.
    */
    'default_sections' => [
        'general_settings' => [
            'title' => 'General Settings',
            'description' => 'Basic application settings',
            'icon' => 'heroicon-o-cog-6-tooth',
            'columns' => 2,
            'is_protected' => true,
            'sort_order' => 1,
        ],
        'appearance' => [
            'title' => 'Appearance',
            'description' => 'Customize the look and feel',
            'icon' => 'heroicon-o-paint-brush',
            'columns' => 2,
            'is_protected' => true,
            'sort_order' => 2,
        ],
        'mail' => [
            'title' => 'Mail Settings',
            'description' => 'Configure email delivery',
            'icon' => 'heroicon-o-envelope',
            'columns' => 2,
            'is_protected' => true,
            'sort_order' => 3,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Default Fields
    |--------------------------------------------------------------------------
    | These fields are seeded automatically on first page load.
    | Remove any group to exclude it from your project, or add new ones.
    */
    'default_fields' => [

        // General
        'app_name' => [
            'group' => 'general_settings',
            'label' => 'Brand Name',
            'type' => 'text',
            'placeholder' => 'Use Filament default',
            'is_protected' => true,
            'default' => env('APP_NAME', 'Laravel'),
            'sort_order' => 1,
        ],
        'app_email' => [
            'group' => 'general_settings',
            'label' => 'Application Email',
            'type' => 'email',
            'placeholder' => 'contact@example.com',
            'prefix_icon' => 'heroicon-o-envelope',
            'required' => true,
            'is_protected' => true,
            'default' => 'hello@example.com',
            'sort_order' => 2,
        ],
        'app_logo' => [
            'group' => 'general_settings',
            'label' => 'Brand Logo',
            'type' => 'image',
            'disk' => 'public',
            'directory' => 'settings',
            'maxSize' => 2048,
            'is_protected' => true,
            'sort_order' => 3,
        ],
        'app_favicon' => [
            'group' => 'general_settings',
            'label' => 'Favicon',
            'type' => 'image',
            'disk' => 'public',
            'directory' => 'settings',
            'maxSize' => 512,
            'is_protected' => true,
            'sort_order' => 4,
        ],
        'brand_logo_height' => [
            'group' => 'general_settings',
            'label' => 'Brand Logo Height',
            'type' => 'text',
            'placeholder' => '2rem',
            'helper_text' => 'Leave empty to use Filament default. Example: 2rem, 4.5rem, 40px.',
            'is_protected' => true,
            'sort_order' => 5,
        ],

        // Appearance
        'primary_color' => [
            'group' => 'appearance',
            'label' => 'Primary Panel Color',
            'type' => 'color',
            'helper_text' => 'Leave empty to use Filament default.',
            'is_protected' => true,
            'sort_order' => 1,
        ],
        'panel_layout' => [
            'group' => 'appearance',
            'label' => 'Panel Layout',
            'type' => 'select',
            'options' => ['default' => 'Filament Default', 'sidebar' => 'Sidebar', 'topbar' => 'Top Navigation'],
            'default' => 'default',
            'is_protected' => true,
            'sort_order' => 2,
        ],
        'sidebar_desktop_mode' => [
            'group' => 'appearance',
            'label' => 'Desktop Sidebar',
            'type' => 'select',
            'options' => [
                'default' => 'Filament Default',
                'collapsible' => 'Collapsible On Desktop',
                'fully_collapsible' => 'Fully Collapsible On Desktop',
            ],
            'default' => 'default',
            'is_protected' => true,
            'sort_order' => 3,
        ],
        'font_family' => [
            'group' => 'appearance',
            'label' => 'Panel Font',
            'type' => 'select',
            'options' => [
                'default' => 'Filament Default',
                'Inter' => 'Inter',
                'Montserrat' => 'Montserrat',
                'Poppins' => 'Poppins',
                'Roboto' => 'Roboto',
                'Open Sans' => 'Open Sans',
                'Lato' => 'Lato',
                'Nunito' => 'Nunito',
            ],
            'default' => 'default',
            'is_protected' => true,
            'sort_order' => 4,
        ],
        'dark_mode' => [
            'group' => 'appearance',
            'label' => 'Dark Mode',
            'type' => 'select',
            'options' => [
                'default' => 'Filament Default',
                'enabled' => 'Enabled',
                'disabled' => 'Disabled',
            ],
            'default' => 'default',
            'is_protected' => true,
            'sort_order' => 5,
        ],
        'items_per_page' => [
            'group' => 'appearance',
            'label' => 'Items Per Page',
            'type' => 'number',
            'min' => 10,
            'max' => 100,
            'default' => 25,
            'is_protected' => true,
            'sort_order' => 6,
        ],

        // Mail
        'MAIL_MAILER' => [
            'group' => 'mail',
            'label' => 'Mail Mailer',
            'type' => 'select',
            'options' => ['smtp' => 'SMTP', 'log' => 'Log', 'array' => 'Array'],
            'default' => 'smtp',
            'is_protected' => true,
            'helper_text' => 'Choose which mailer to use for sending emails',
            'sort_order' => 1,
        ],
        'MAIL_HOST' => [
            'group' => 'mail',
            'label' => 'Mail Host',
            'type' => 'text',
            'placeholder' => 'smtp.mailtrap.io',
            'default' => 'smtp.mailtrap.io',
            'is_protected' => true,
            'helper_text' => 'SMTP server address',
            'sort_order' => 2,
        ],
        'MAIL_PORT' => [
            'group' => 'mail',
            'label' => 'Mail Port',
            'type' => 'number',
            'default' => 2525,
            'min' => 1,
            'max' => 65535,
            'is_protected' => true,
            'helper_text' => 'SMTP server port',
            'sort_order' => 3,
        ],
        'MAIL_USERNAME' => [
            'group' => 'mail',
            'label' => 'Mail Username',
            'type' => 'text',
            'placeholder' => 'your-username',
            'is_protected' => true,
            'helper_text' => 'SMTP username for authentication',
            'sort_order' => 4,
        ],
        'MAIL_PASSWORD' => [
            'group' => 'mail',
            'label' => 'Mail Password',
            'type' => 'password',
            'is_protected' => true,
            'helper_text' => 'SMTP password for authentication',
            'sort_order' => 5,
        ],
        'MAIL_FROM_ADDRESS' => [
            'group' => 'mail',
            'label' => 'From Address',
            'type' => 'email',
            'placeholder' => 'hello@example.com',
            'default' => 'hello@example.com',
            'is_protected' => true,
            'helper_text' => 'Email address that appears in the from field',
            'sort_order' => 6,
        ],
    ],
];
