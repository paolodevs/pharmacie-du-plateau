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

    // Ordonnance JAMAIS traitée : supprimée après ce nombre de jours (valeur provisoire à valider avec la pharmacienne).
    // Une ordonnance traitée est supprimée tout de suite.
    'ordonnance_jours' => (int) env('ORDONNANCE_JOURS', 7),

    // Demandes traitées (sans ordonnance) conservées ce nombre de mois, puis supprimées (valeur provisoire).
    'demandes_conservation_mois' => (int) env('DEMANDES_CONSERVATION_MOIS', 12),

    // Entrées du journal conservées ce nombre de mois (valeur provisoire à valider avec la pharmacienne).
    'journal_conservation_mois' => (int) env('JOURNAL_CONSERVATION_MOIS', 12),

    // Lien WhatsApp du médecin pour le « conseil médical ». LIEN D'EXEMPLE : à remplacer dans .env (WHATSAPP_CONSEIL_URL).
    'whatsapp_conseil' => env('WHATSAPP_CONSEIL_URL', 'https://wa.me/22900000000'),
];
