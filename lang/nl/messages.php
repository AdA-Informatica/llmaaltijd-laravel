<?php

declare(strict_types=1);

return [
    'meals' => [
        'created' => 'Maaltijd aangemaakt.',
        'updated' => 'Maaltijd bijgewerkt.',
        'deleted' => 'Maaltijd verwijderd.',
    ],

    'validation' => [
        'meal_name_required' => 'Vul een naam voor de maaltijd in.',
        'servings_required' => 'Vul het aantal porties in.',
        'servings_integer' => 'Het aantal porties moet een heel getal zijn.',
        'prep_day_required' => 'Kies een voorbereidingsdag.',
        'ingredients_required' => 'Voeg minimaal één ingrediënt toe.',
        'ingredient_label_required' => 'Vul een ingrediënt in.',
        'ingredient_quantity_required' => 'Vul een hoeveelheid in.',
        'ingredient_quantity_numeric' => 'De hoeveelheid moet een getal zijn.',
        'ingredient_unit_required' => 'Kies een eenheid.',
        'barcode_required' => 'Er is geen barcode gescand.',
        'barcode_format' => 'Dit is geen geldige productbarcode. Een barcode bestaat uit 8 tot 14 cijfers.',
        'search_term_required' => 'Vul een zoekterm in.',
        'search_term_min' => 'Een zoekterm bestaat uit minimaal :min tekens.',
        'search_term_max' => 'Een zoekterm bestaat uit maximaal :max tekens.',
        'name_required' => 'Vul je naam in.',
        'email_required' => 'Vul je e-mailadres in.',
        'email_invalid' => 'Je e-mailadres is ongeldig.',
        'email_unique' => 'Dit e-mailadres is al in gebruik.',
        'password_required' => 'Vul een wachtwoord in.',
        'password_min' => 'Je wachtwoord moet minimaal 8 tekens lang zijn.',
        'password_confirmed' => 'Je wachtwoorden komen niet overeen.',
    ],

    'authentication' => [
        'invalid_credentials' => 'De combinatie van het e-mailadres en wachtwoord klopt niet.',
    ],
];
