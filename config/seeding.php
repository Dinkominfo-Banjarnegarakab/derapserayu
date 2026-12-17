<?php

return [
    'staff' => [
        'admin' => [
            'name' => 'Administrator Derap Serayu',
            'email' => env('ADMIN_EMAIL'),
            'password' => env('ADMIN_PASSWORD'),
        ],
        'editor' => [
            'name' => 'Editor Derap Serayu',
            'email' => env('EDITOR_EMAIL'),
            'password' => env('EDITOR_PASSWORD'),
        ],
    ],
];
