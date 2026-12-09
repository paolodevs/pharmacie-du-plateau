<?php

/*
| Réglages propres à la Pharmacie du Plateau.
| Les valeurs viennent du fichier .env (jamais écrites dans le code).
*/
return [
    // Compte administrateur créé par : php artisan db:seed --class=AdminSeeder
    'admin' => [
        'nom' => env('ADMIN_NAME', 'Administrateur'),
        'email' => env('ADMIN_EMAIL'),
        'mot_de_passe' => env('ADMIN_PASSWORD'),
    ],

    // Durée de conservation (en années) de l'identité d'un client après la suppression de son compte.
    // VALEUR PROVISOIRE : à confirmer avec la pharmacienne, puis à écrire dans la page « Confidentialité ».
    'conservation_annees' => (int) env('CONSERVATION_ANNEES', 5),
];
