<?php
return [
    'logo' => [
        'dir' => 'logos', // Sous-dossier dans 'uploads/'
        'max_size' => 2 * 1024 * 1024, // 2MB
        'allowed_types' => [
            'image/jpeg',
            'image/png',
            'image/svg+xml'
        ],
        'compression_quality' => 80 // Qualité JPEG (0-100)
    ],
    'document' => [
        'dir' => 'documents',
        'max_size' => 5 * 1024 * 1024, // 5MB
        'allowed_types' => [
            'application/pdf',
            'application/msword'
        ]
    ]
];