<?php

namespace App\Support;

/**
 * Liste des accès que l'administratrice peut cocher pour chaque employé.
 * L'administratrice a toujours tous les accès. La consultation des plannings n'est PAS une case ici : l'administratrice seule voit tout ;
 * un poste de direction peut se voir accorder certains postes (voir Poste::direction et User::planning_postes). Pour ajouter un accès : une ligne ici, puis le protéger dans routes/web.php.
 */
final class Permissions
{
    /** clé => [libellé, explication] */
    public const CATALOGUE = [
        'demandes.repondre' => ['Répondre aux demandes', 'Recevoir l’alerte et répondre aux ordonnances et aux demandes de disponibilité des produits.'],
        'horaires.gerer' => ['Gérer horaires et gardes', 'Modifier les horaires habituels et le calendrier des gardes.'],
        'publications.gerer' => ['Gérer les publications', 'Créer, publier et retirer les publications de sensibilisation.'],
        'catalogue.gerer' => ['Gérer le miel et le catalogue', 'Modifier le contenu du catalogue et du miel.'],
        'journal.voir' => ['Consulter le journal', 'Voir qui a fait quoi dans l’espace de gestion.'],
    ];

    /** @return list<string> */
    public static function cles(): array
    {
        return array_keys(self::CATALOGUE);
    }

    /** Accès donnés à un employé tant que l'administratrice n'a rien choisi d'autre : répondre aux demandes. */
    public static function defautEmploye(): array
    {
        return ['demandes.repondre'];
    }

    /** Ne garde que des clés connues, sans doublon, dans l'ordre du catalogue. */
    public static function nettoyer(?array $liste): array
    {
        return array_values(array_intersect(self::cles(), $liste ?? []));
    }
}
