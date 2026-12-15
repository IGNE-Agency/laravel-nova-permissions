<?php

declare(strict_types=1);

return [
    'no_permission' => 'Je mag geen rollen beheren.',
    'create' => [
        'denied' => 'Je mag geen rollen aanmaken.',
    ],
    'edit' => [
        'own_role' => 'Je hebt deze rol zelf, dus je kunt hem niet wijzigen. Vraag iemand die de rol niet heeft.',
        'denied' => 'Je mag deze rol niet wijzigen.',
    ],
    'grant' => [
        'denied' => 'Je mag dit recht niet toekennen.',
    ],
    'assign' => [
        'self' => 'Je kunt je eigen rollen niet wijzigen. Vraag iemand anders.',
        'denied' => 'Je mag deze rol niet aan deze gebruiker geven of afnemen.',
    ],
    'rename' => [
        'app_role' => 'De app is afhankelijk van deze rol, dus hij kan niet worden hernoemd.',
        'denied' => 'Je mag deze rol niet hernoemen.',
    ],
    'delete' => [
        'app_role' => 'De app is afhankelijk van deze rol, dus hij kan niet worden verwijderd.',
        'denied' => 'Je mag deze rol niet verwijderen.',
    ],
];
