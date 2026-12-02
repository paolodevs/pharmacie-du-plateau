# Fichier sans accents : les accents des textes sont ecrits en entites HTML.
$utf8 = New-Object System.Text.UTF8Encoding($false)
$debut = '<div class="notice[^"]*"[^>]*>\s*<span class="notice-icon"[^>]*>[^<]*</span>\s*<p>'
$tout = '(?:(?!</p>)[\s\S])*?'

function Retirer($nom, $mot) {
    $f = Get-ChildItem resources\views -Recurse -Filter $nom | Select-Object -First 1
    $t = [IO.File]::ReadAllText($f.FullName, [Text.Encoding]::UTF8)
    $pat = '[ \t]*' + $debut + $tout + $mot + $tout + '</p>\s*</div>'
    $n = [regex]::Matches($t, $pat).Count
    if ($n -eq 1) {
        [IO.File]::WriteAllText($f.FullName, [regex]::Replace($t, $pat, ''), $utf8)
        "RETIRE      $nom : $mot"
    } else {
        "A VERIFIER  $nom : $n resultat(s) pour '$mot'"
    }
}

function Reecrire($nom, $mot, $texte) {
    $f = Get-ChildItem resources\views -Recurse -Filter $nom | Select-Object -First 1
    $t = [IO.File]::ReadAllText($f.FullName, [Text.Encoding]::UTF8)
    $pat = '(' + $debut + ')' + $tout + $mot + $tout + '(</p>\s*</div>)'
    $n = [regex]::Matches($t, $pat).Count
    if ($n -eq 1) {
        $remplacement = '${1}' + $texte + '${2}'
        [IO.File]::WriteAllText($f.FullName, [regex]::Replace($t, $pat, $remplacement), $utf8)
        "REECRIT     $nom : $mot"
    } else {
        "A VERIFIER  $nom : $n resultat(s) pour '$mot'"
    }
}

# --- 19 encadres a retirer ---
Retirer 'admin-catalogue.blade.php' 'gestion de stock'
Retirer 'admin-catalogue.blade.php' 'Photos du vrai miel'
Retirer 'admin-comptes.blade.php' 'dans le prototype'
Retirer 'espace-client.blade.php' 'sans authentification'
Retirer 'mes-commandes.blade.php' 'Prototype statique'
Retirer 'mes-demandes.blade.php' 'ne vaut ni validation'
Retirer 'profil.blade.php' 'Pas de compte r'
Retirer 'reinitialisation.blade.php' 'Flux de d'
Retirer 'connexion-pro.blade.php' 'visuel uniquement'
Retirer 'detail-pro.blade.php' 'fictif'
Retirer 'file-pro.blade.php' 'interface uniquement'
Retirer 'transmission-pro.blade.php' 'envoie rien'
Retirer 'catalogue.blade.php' 'Pas de garantie de disponibilit'
Retirer 'confidentialite.blade.php' 'Prototype statique'
Retirer 'horaires.blade.php' 'organisez'
Retirer 'index.blade.php' 'Informations . confirmer'
Retirer 'mentions-legales.blade.php' 'mod.le de travail'
Retirer 'miel.blade.php' 'commande .ventuelle'
Retirer 'presentation.blade.php' '.change direct'

# --- 7 encadres a reecrire ---
Reecrire 'journal-actions.blade.php' 'Aucun journal r.el' 'Ne jamais inclure d&rsquo;information m&eacute;dicale ou personnelle dans les journaux, r&eacute;f&eacute;rences ou URL.'
Reecrire 'mes-demandes.blade.php' 'aucune ordonnance ici' 'N&rsquo;envoyez aucune ordonnance par cette page : l&rsquo;envoi d&rsquo;ordonnance n&rsquo;est pas encore disponible.'
Reecrire 'messagerie.blade.php' 'Pas un service d' 'Pas un service d&rsquo;urgence : les r&eacute;ponses ne sont pas imm&eacute;diates. Ne communiquez aucune donn&eacute;e de sant&eacute; dans la messagerie.'
Reecrire 'notifications-pro.blade.php' 'notification interne de commande' 'Une notification interne de commande ne doit contenir aucune donn&eacute;e personnelle ni m&eacute;dicale.'
Reecrire 'catalogue.blade.php' 'Aucune vente de m' 'Aucun m&eacute;dicament n&rsquo;est vendu &agrave; distance. Pour toute question, adressez-vous directement &agrave; la pharmacie.'
Reecrire 'contact.blade.php' 'Formulaire de d' 'N&rsquo;y saisissez pas d&rsquo;information m&eacute;dicale.'
Reecrire 'horaires.blade.php' 'r.gle de planning' 'Le statut affich&eacute; est indicatif : il ne garantit ni la pr&eacute;sence du personnel ni la disponibilit&eacute; d&rsquo;un produit.'