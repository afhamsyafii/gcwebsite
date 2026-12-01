<?php

return [
    'modules' => [
        'dashboard' => ['view'],
        'analytics' => ['view'], 'users' => ['view', 'create', 'update', 'delete'],
        'roles' => ['view', 'manage'], 'permissions' => ['manage'], 'audit' => ['view'],
        'pages' => ['view', 'create', 'update', 'delete', 'publish'],
        'services' => ['view', 'create', 'update', 'delete'], 'products' => ['view', 'create', 'update', 'delete'],
        'menus' => ['view', 'create', 'update', 'delete'], 'media' => ['view', 'create', 'update', 'delete'],
        'insights' => ['view', 'create', 'update', 'delete', 'publish'],
        'careers' => ['view', 'create', 'update', 'delete'], 'applications' => ['view', 'update', 'delete', 'download'],
        'contacts' => ['view', 'delete'], 'settings' => ['view', 'update'], 'corporate_profile' => ['view', 'update'],
        'partners' => ['view', 'create', 'update', 'delete'], 'clients' => ['view', 'create', 'update', 'delete', 'download', 'publish'],
        'accomplishments' => ['view', 'create', 'update', 'delete'],
        'institutions' => ['view', 'create', 'update', 'delete'], 'employees' => ['view', 'create', 'update', 'delete'],
        'forms' => ['view', 'create', 'update', 'publish', 'archive'],
        'submissions' => ['view', 'update', 'download', 'export', 'anonymize'],
        'recaptcha' => ['manage'],
        'knowledge' => ['view', 'create', 'update', 'publish', 'delete', 'categories', 'media', 'feedback'],
        'faqs' => ['view', 'create', 'update', 'publish', 'delete'],
        'notifications' => ['view', 'update'],
    ],
];
