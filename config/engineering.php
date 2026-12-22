<?php

return [
    'project_summary_unicode_font' => '/usr/share/fonts/truetype/unifont/unifont.ttf',
    'bast_pdf_binary' => '/usr/local/bin/wkhtmltopdf',
    'application_version' => '2026.12.22-project-modules1',
    'budget_code_units' => ['SJA 1' => '1', 'SJA 2' => '2', 'SJA 5' => '4'],
    'mfa_roles' => array_values(array_filter(array_map(
        static fn (string $role): string => match (trim($role)) {
            'engineering_administrator' => 'engineering_administration',
            default => trim($role),
        },
        explode(',', (string) env('ENGINEERING_MFA_ROLES', '')),
    ))),
    'trial_database' => env('ENGINEERING_TRIAL_DATABASE', false),
    'workflow_enabled' => env('ENGINEERING_WORKFLOW_ENABLED', false),
    'clamscan_binary' => env('ENGINEERING_CLAMSCAN_BIN', '/usr/bin/clamscan'),
    'clamd_socket' => env('ENGINEERING_CLAMD_SOCKET'),
];
