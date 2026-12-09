<?php

// Redes locales (fichas con la clave local): las comarcas, cada una un paquete que se activa entero en Ajustes › Redes
// locales, y los territorios de sus pestañas; solo salen las que tienen redes. marks: las iniciales de su ficha; color:
// el de su ficha y su pestaña en el inicio (con el blanco encima; cada red va con el suyo); country: ISO 3166.
return [
    'territories' => [
        'bizkaia' => [
            'country' => 'ES',
            'names' => ['es' => 'Bizkaia', 'eu' => 'Bizkaia', 'en' => 'Biscay', 'fr' => 'Biscaye'],
        ],
        'gipuzkoa' => [
            'country' => 'ES',
            'names' => ['es' => 'Gipuzkoa', 'eu' => 'Gipuzkoa', 'en' => 'Gipuzkoa', 'fr' => 'Guipuscoa'],
        ],
    ],
    'packs' => [
        'ezkerraldea' => [
            'territory' => 'bizkaia',
            'color' => '#7E3428',
            'names' => ['es' => 'Margen izquierda', 'eu' => 'Ezkerraldea', 'en' => 'Left Bank', 'fr' => 'Rive gauche'],
            'marks' => ['es' => 'MI', 'eu' => 'EZ', 'en' => 'LB', 'fr' => 'RG'],
        ],
        'eskuinaldea' => [
            'territory' => 'bizkaia',
            'color' => '#245C4A',
            'names' => ['es' => 'Margen derecha', 'eu' => 'Eskuinaldea', 'en' => 'Right Bank', 'fr' => 'Rive droite'],
            'marks' => ['es' => 'MD', 'eu' => 'ES', 'en' => 'RB', 'fr' => 'RD'],
        ],
        'kostaldea' => [
            'territory' => 'bizkaia',
            'color' => '#3C4C86',
            'names' => ['es' => 'Costa de Bizkaia', 'eu' => 'Bizkaiko kostaldea', 'en' => 'Biscay coast',
                'fr' => 'Côte de Biscaye'],
            'marks' => ['es' => 'CB', 'eu' => 'BK', 'en' => 'BC', 'fr' => 'CB'],
        ],
        'bilbo-inguruak' => [
            'territory' => 'bizkaia',
            'color' => '#6A4A2A',
            'names' => ['es' => 'Bilbao y alrededores', 'eu' => 'Bilbo eta inguruak', 'en' => 'Greater Bilbao',
                'fr' => 'Bilbao et ses environs'],
            'marks' => ['es' => 'BA', 'eu' => 'BI', 'en' => 'GB', 'fr' => 'BE'],
        ],
        'bidasoa' => [
            'territory' => 'gipuzkoa',
            'color' => '#2B4F7E',
            'names' => ['es' => 'Bidasoa y Oarsoaldea', 'eu' => 'Bidasoa eta Oarsoaldea', 'en' => 'Bidasoa and Oarsoaldea',
                'fr' => 'Bidassoa et Oarsoaldea'],
            'marks' => ['es' => 'BO', 'eu' => 'BO', 'en' => 'BO', 'fr' => 'BO'],
        ],
        'donostialdea' => [
            'territory' => 'gipuzkoa',
            'color' => '#1E5E62',
            'names' => ['es' => 'Donostialdea y la costa', 'eu' => 'Donostialdea eta kostaldea',
                'en' => 'Donostialdea and the coast', 'fr' => 'Donostialdea et la côte'],
            'marks' => ['es' => 'DC', 'eu' => 'DK', 'en' => 'DC', 'fr' => 'DC'],
        ],
        'deba' => [
            'territory' => 'gipuzkoa',
            'color' => '#4E5A22',
            'names' => ['es' => 'Debabarrena y Debagoiena', 'eu' => 'Debabarrena eta Debagoiena', 'en' => 'Deba valleys',
                'fr' => 'Vallées de la Deba'],
            'marks' => ['es' => 'DE', 'eu' => 'DE', 'en' => 'DV', 'fr' => 'VD'],
        ],
    ],
];
