<?php

declare(strict_types=1);

return [
    'custom' => [
        'name' => [
            'required' => 'Vul je naam in.',
        ],

        'email' => [
            'required' => 'Vul een e-mailadres in.',
            'email' => 'Vul een geldig e-mailadres in.',
            'unique' => 'Dit e-mailadres is al in gebruik.',
        ],

        'password' => [
            'required' => 'Vul een wachtwoord in.',
            'min' => 'Je wachtwoord moet minstens 8 tekens lang zijn.',
            'confirmed' => 'De wachtwoorden komen niet overeen.',
        ],

        'terms' => [
            'accepted' => 'Je moet akkoord gaan met de algemene voorwaarden.',
        ],
    ],

];
