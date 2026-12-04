<?php

// Redes locales (las fichas con la clave local): las comarcas, cada una un paquete que se activa entero en Ajustes ›
// Redes locales, y los territorios de sus pestañas. Solo salen las comarcas con alguna red y sus territorios. mark: las
// iniciales de la ficha de la comarca; color: el de su ficha y el de sus redes en el inicio.
return [
    'territories' => [
        'bizkaia' => [
            'names' => ['es' => 'Bizkaia', 'eu' => 'Bizkaia', 'en' => 'Biscay', 'fr' => 'Biscaye'],
        ],
        'gipuzkoa' => [
            'names' => ['es' => 'Gipuzkoa', 'eu' => 'Gipuzkoa', 'en' => 'Gipuzkoa', 'fr' => 'Guipuscoa'],
        ],
    ],
    'packs' => [
        'ezkerraldea' => [
            'territory' => 'bizkaia',
            'color' => '#7E3428',
            'mark' => 'MI',
            'names' => ['es' => 'Margen izquierda', 'eu' => 'Ezkerraldea', 'en' => 'Left Bank', 'fr' => 'Rive gauche'],
        ],
        'eskuinaldea' => [
            'territory' => 'bizkaia',
            'color' => '#245C4A',
            'mark' => 'MD',
            'names' => ['es' => 'Margen derecha', 'eu' => 'Eskuinaldea', 'en' => 'Right Bank', 'fr' => 'Rive droite'],
        ],
        'kostaldea' => [
            'territory' => 'bizkaia',
            'color' => '#3C4C86',
            'mark' => 'CB',
            'names' => ['es' => 'Costa de Bizkaia', 'eu' => 'Bizkaiko kostaldea', 'en' => 'Bizkaia coast',
                'fr' => 'Côte de Biscaye'],
        ],
        'bilbo-inguruak' => [
            'territory' => 'bizkaia',
            'color' => '#6A4A2A',
            'mark' => 'BA',
            'names' => ['es' => 'Bilbao y alrededores', 'eu' => 'Bilbo eta inguruak', 'en' => 'Bilbao and around',
                'fr' => 'Bilbao et alentours'],
        ],
        'bidasoa' => [
            'territory' => 'gipuzkoa',
            'color' => '#2B4F7E',
            'mark' => 'BO',
            'names' => ['es' => 'Bidasoa y Oarsoaldea', 'eu' => 'Bidasoa eta Oarsoaldea', 'en' => 'Bidasoa and Oarsoaldea',
                'fr' => 'Bidassoa et Oarsoaldea'],
        ],
        'donostialdea' => [
            'territory' => 'gipuzkoa',
            'color' => '#1E5E62',
            'mark' => 'DC',
            'names' => ['es' => 'Donostialdea y costa', 'eu' => 'Donostialdea eta kostaldea',
                'en' => 'Donostialdea and coast', 'fr' => 'Donostialdea et côte'],
        ],
        'deba' => [
            'territory' => 'gipuzkoa',
            'color' => '#4E5A22',
            'mark' => 'DE',
            'names' => ['es' => 'Deba', 'eu' => 'Debabarrena eta Debagoiena', 'en' => 'Deba valley',
                'fr' => 'Vallée de la Deba'],
        ],
    ],
];
