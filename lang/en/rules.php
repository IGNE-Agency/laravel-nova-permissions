<?php

declare(strict_types=1);

return [
    'no_permission' => 'You may not manage roles.',
    'create' => [
        'denied' => 'You may not create roles.',
    ],
    'edit' => [
        'own_role' => 'You hold this role yourself, so you cannot change it. Ask someone who does not hold it.',
        'denied' => 'You may not change this role.',
    ],
    'grant' => [
        'denied' => 'You may not grant this permission.',
    ],
    'assign' => [
        'self' => 'You cannot change your own roles. Ask someone else.',
        'denied' => 'You may not give this role to this user or take it away.',
    ],
    'rename' => [
        'app_role' => 'The app relies on this role, so it cannot be renamed.',
        'denied' => 'You may not rename this role.',
    ],
    'delete' => [
        'app_role' => 'The app relies on this role, so it cannot be deleted.',
        'denied' => 'You may not delete this role.',
    ],
];
