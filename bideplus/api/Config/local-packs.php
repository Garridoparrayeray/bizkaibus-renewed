<?php

// Las comarcas de las redes locales (las de scope = local): cada una es un paquete que se activa entero en
// Ajustes › Redes locales. Al activarlo, sus redes salen en el inicio y en «Todas las redes», y sus horarios se guardan
// en el móvil para usarlos sin conexión; al desactivarlo, se borran. Cada red dice la suya en su ficha
// (local.pack) y su pueblo (local.town). Solo salen las comarcas que tienen alguna red.
// mark: las iniciales de su ficha; color: el de su ficha y el de las de sus redes en el inicio.
return [
    'ezkerraldea' => [
        'territory' => 'Bizkaia',
        'color' => '#7E3428',
        'mark' => 'MI',
        'names' => ['es' => 'Margen izquierda', 'eu' => 'Ezkerraldea', 'en' => 'Left Bank', 'fr' => 'Rive gauche'],
    ],
    'eskuinaldea' => [
        'territory' => 'Bizkaia',
        'color' => '#245C4A',
        'mark' => 'MD',
        'names' => ['es' => 'Margen derecha', 'eu' => 'Eskuinaldea', 'en' => 'Right Bank', 'fr' => 'Rive droite'],
    ],
    'kostaldea' => [
        'territory' => 'Bizkaia',
        'color' => '#3C4C86',
        'mark' => 'CB',
        'names' => ['es' => 'Costa de Bizkaia', 'eu' => 'Bizkaiko kostaldea', 'en' => 'Bizkaia coast',
            'fr' => 'Côte de Biscaye'],
    ],
    'bilbo-inguruak' => [
        'territory' => 'Bizkaia',
        'color' => '#6A4A2A',
        'mark' => 'BA',
        'names' => ['es' => 'Bilbao y alrededores', 'eu' => 'Bilbo eta inguruak', 'en' => 'Bilbao and around',
            'fr' => 'Bilbao et alentours'],
    ],
    'bidasoa' => [
        'territory' => 'Gipuzkoa',
        'color' => '#2B4F7E',
        'mark' => 'BO',
        'names' => ['es' => 'Bidasoa y Oarsoaldea', 'eu' => 'Bidasoa eta Oarsoaldea', 'en' => 'Bidasoa and Oarsoaldea',
            'fr' => 'Bidassoa et Oarsoaldea'],
    ],
    'donostialdea' => [
        'territory' => 'Gipuzkoa',
        'color' => '#1E5E62',
        'mark' => 'DC',
        'names' => ['es' => 'Donostialdea y costa', 'eu' => 'Donostialdea eta kostaldea',
            'en' => 'Donostialdea and coast', 'fr' => 'Donostialdea et côte'],
    ],
    'deba' => [
        'territory' => 'Gipuzkoa',
        'color' => '#4E5A22',
        'mark' => 'DE',
        'names' => ['es' => 'Deba', 'eu' => 'Debabarrena eta Debagoiena', 'en' => 'Deba valley', 'fr' => 'Vallée de la Deba'],
    ],
];
