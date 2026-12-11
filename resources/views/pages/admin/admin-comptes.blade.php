@extends('layouts.admin')

@section('title', 'Comptes professionnels & rôles · Pharmacie du Plateau')
@section('description', 'Création des comptes du personnel, rôles, désactivation et mots de passe.')
@section('page', 'admin-comptes')
@section('crumb', 'Comptes professionnels & rôles')
@section('heading', 'Comptes professionnels & rôles')
@section('lead', 'Créez les comptes du personnel, choisissez le poste et cochez les accès de chaque employé(e), désactivez ou supprimez un compte. Chaque action est enregistrée dans le journal. Les clients gèrent leur compte eux-mêmes (voir « Clients »).')
@section('reel', '1')

@section('content')
@php
    $roles = ['admin' => 'Administratrice', 'employe' => 'Employé(e)'];
    $moi = auth()->user();
@endphp

@if (session('status'))
  <div class="notice"><span class="notice-icon">i</span><p>{{ session('status') }}</p></div>
@endif
@if ($errors->any())
  <div class="notice notice-danger"><span class="notice-icon">!</span><p>{{ $errors->first() }}</p></div>
@endif

<div class="table-toolbar"><h2 style="font-size:1.8rem">Comptes</h2><span class="badge">{{ $comptes->total() }} résultat{{ $comptes->total() > 1 ? 's' : '' }}</span></div>

<form method="GET" action="{{ route('admin-comptes') }}" class="adm-filters" role="search">
  <input class="filter-control" type="search" name="q" value="{{ $q }}" placeholder="Nom ou e-mail" aria-label="Rechercher un compte">
  <select class="filter-control" name="role" aria-label="Filtrer par rôle">
    <option value="">Tous les rôles</option>
    @foreach ($roles as $cle => $libelle)
      <option value="{{ $cle }}" @selected($role === $cle)>{{ $libelle }}</option>
    @endforeach
  </select>
  <select class="filter-control" name="statut" aria-label="Filtrer par état">
    <option value="">Tous les états</option>
    <option value="actif" @selected($statut === 'actif')>Actifs</option>
    <option value="desactive" @selected($statut === 'desactive')>Désactivés</option>
  </select>
  <button class="button button-small" type="submit">Filtrer</button>
  @if ($q !== '' || $role || $statut) <a class="button button-small button-secondary" href="{{ route('admin-comptes') }}">Réinitialiser</a> @endif
</form>

@if ($comptes->isEmpty())
  <p class="muted">Aucun compte ne correspond à cette recherche.</p>
@else
  <div class="data-table-wrap">
    <table class="data-table adm-stacked">
      <caption class="visually-hidden">Comptes de la pharmacie</caption>
      <thead><tr><th>Compte</th><th>Rôle et accès</th><th>État</th><th>Actions</th></tr></thead>
      <tbody>
        @foreach ($comptes as $c)
          @php $estMoi = $c->is($moi); @endphp
          <tr>
            <td data-label="Compte">
              <strong>{{ $c->name }}</strong>@if ($estMoi) <span class="badge">Vous</span>@endif<br>
              <span class="small muted">{{ $c->email }}</span>
            </td>
            <td data-label="Rôle et accès">
              @if ($estMoi)
                {{ $roles[$c->role] ?? $c->role }}
              @else
                <form method="POST" action="{{ route('comptes.role', $c) }}" class="adm-inline">
                  @csrf
                  @method('PUT')
                  <select name="role" class="filter-control" aria-label="Rôle de {{ $c->name }}">
                    @foreach ($roles as $cle => $libelle)
                      <option value="{{ $cle }}" @selected($c->role === $cle)>{{ $libelle }}</option>
                    @endforeach
                  </select>
                  <button class="button button-small button-secondary" type="submit">Changer</button>
                </form>
              @endif

              @if ($c->isAdmin())
                <p class="small muted" style="margin-top:8px">Tous les accès.</p>
              @else
                <p class="small" style="margin-top:8px">
                  <strong>{{ $c->poste?->nom ?? 'Sans poste' }}</strong><br>
                  <span class="muted">{{ collect($c->permissionsEffectives())->map(fn ($p) => $catalogue[$p][0])->implode(' · ') ?: 'Aucun accès particulier' }}</span>
                </p>
                @unless ($estMoi)
                <details style="margin-top:8px">
                  <summary>Poste et accès</summary>
                  <form method="POST" action="{{ route('comptes.acces', $c) }}" style="margin-top:8px" data-acces-form>
                    @csrf
                    @method('PUT')
                    <label class="small" for="poste-{{ $c->id }}">Poste</label>
                    <select id="poste-{{ $c->id }}" name="poste_id" class="filter-control" data-poste-select>
                      <option value="">— aucun —</option>
                      @foreach ($postes as $poste)
                        <option value="{{ $poste->id }}" data-permissions="{{ json_encode($poste->permissions ?? []) }}" data-direction="{{ $poste->direction ? '1' : '0' }}" @selected($c->poste_id === $poste->id)>{{ $poste->nom }}</option>
                      @endforeach
                    </select>
                    <p class="small muted">Choisir un poste coche d’office ses accès habituels ; vous pouvez ensuite en ajouter ou en retirer.</p>
                    @foreach ($catalogue as $cle => [$libelle, $explication])
                      <label style="display:flex;gap:8px;align-items:flex-start;margin:6px 0">
                        <input type="checkbox" name="permissions[]" value="{{ $cle }}" @checked($c->aPermission($cle))>
                        <span><strong>{{ $libelle }}</strong><br><span class="small muted">{{ $explication }}</span></span>
                      </label>
                    @endforeach
                    <div data-planning-section @if (! $c->estDirection()) hidden @endif style="margin-top:10px">
                      <p class="small"><strong>Plannings que cette personne peut consulter</strong><br><span class="muted">Poste de direction : cochez les postes dont elle voit le planning. Sans case cochée, elle ne voit aucun planning d’autrui. Vous seule voyez tout.</span></p>
                      @foreach ($postes as $p)
                        <label style="display:flex;gap:8px;align-items:center;margin:4px 0">
                          <input type="checkbox" name="planning_postes[]" value="{{ $p->id }}" @checked(in_array($p->id, $c->planning_postes ?? [], true))>
                          <span>{{ $p->nom }}</span>
                        </label>
                      @endforeach
                    </div>
                    <button class="button button-small" type="submit">Enregistrer les accès</button>
                  </form>
                </details>
                @endunless
              @endif
            </td>
            <td data-label="État">
              <span class="badge">{{ $c->actif ? 'Actif' : 'Désactivé' }}</span><br>
              <span class="small muted">{{ $c->derniere_connexion ? 'Vu le '.$c->derniere_connexion->format('d/m/Y H:i') : 'Jamais connecté' }}</span>
            </td>
            <td data-label="Actions">
              @if ($estMoi)
                <span class="small muted">Votre propre compte ne se modifie pas ici.</span>
              @else
                @if ($c->actif)
                  <form method="POST" action="{{ route('comptes.desactiver', $c) }}" onsubmit="return confirm(@js('Désactiver le compte de '.$c->name.' ? La personne sera déconnectée.'));">
                    @csrf
                    @method('PUT')
                    <button class="button button-small" type="submit">Désactiver</button>
                  </form>
                @else
                  <form method="POST" action="{{ route('comptes.reactiver', $c) }}">
                    @csrf
                    @method('PUT')
                    <button class="button button-small" type="submit">Réactiver</button>
                  </form>
                  <form method="POST" action="{{ route('comptes.supprimer', $c) }}" style="margin-top:8px" onsubmit="return confirm(@js('Supprimer DÉFINITIVEMENT le compte de '.$c->name.' ? Cette action est irréversible. Ses actions passées resteront visibles dans le journal.'));">
                    @csrf
                    @method('DELETE')
                    <button class="button button-small button-secondary" type="submit">Supprimer définitivement</button>
                  </form>
                @endif
                @if (! $c->doit_changer_mot_de_passe)
                  <p class="small muted" style="margin-top:8px">Mot de passe choisi par la personne : seule elle peut le changer (« Mot de passe oublié »).</p>
                @else
                <details style="margin-top:8px">
                  <summary>Nouveau mot de passe provisoire</summary>
                  <form method="POST" action="{{ route('comptes.mot-de-passe', $c) }}" class="adm-inline" style="margin-top:8px">
                    @csrf
                    @method('PUT')
                    <input id="mdp-provisoire-{{ $c->id }}" class="filter-control" type="password" name="password" minlength="12" required autocomplete="new-password" placeholder="12 caractères minimum" aria-label="Nouveau mot de passe de {{ $c->name }}">
                    <label class="small"><input type="checkbox" data-toggle-password="mdp-provisoire-{{ $c->id }}"> Afficher le mot de passe</label>
                    <button class="button button-small button-secondary" type="submit">Enregistrer</button>
                  </form>
                </details>
                @endif
              @endif
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>

  @if ($comptes->hasPages())
    <p class="small" style="margin-top:14px">
      @if ($comptes->previousPageUrl()) <a href="{{ $comptes->previousPageUrl() }}">← Précédents</a> @endif
      Page {{ $comptes->currentPage() }} sur {{ $comptes->lastPage() }}
      @if ($comptes->nextPageUrl()) <a href="{{ $comptes->nextPageUrl() }}">Suivants →</a> @endif
    </p>
  @endif
@endif

<form class="form-panel" method="POST" action="{{ route('comptes.store') }}" style="margin-top:28px" autocomplete="off" data-creation-form>
  @csrf
  <input type="hidden" name="permissions_form" value="1">
  <h3>Créer un compte du personnel</h3>
  <p class="muted">Choisissez un mot de passe provisoire et transmettez-le de vive voix. Il ne sera jamais affiché ni enregistré en clair.</p>
  <div class="field-grid">
    <div class="field"><label for="nc-nom">Nom et prénom</label><input id="nc-nom" name="name" value="{{ old('name') }}" required maxlength="255"></div>
    <div class="field"><label for="nc-email">Adresse e-mail</label><input id="nc-email" type="email" name="email" value="{{ old('email') }}" required maxlength="255"></div>
  </div>
  <div class="field-grid">
    <div class="field">
      <label for="nc-role">Rôle</label>
      <select id="nc-role" name="role" required>
        <option value="employe" @selected(old('role', 'employe') === 'employe')>Employé(e)</option>
        <option value="admin" @selected(old('role') === 'admin')>Administratrice</option>
      </select>
    </div>
    <div class="field">
      <label for="nc-poste">Poste (employé(e))</label>
      <select id="nc-poste" name="poste_id" data-poste-select>
        <option value="">— aucun —</option>
        @foreach ($postes as $poste)
          <option value="{{ $poste->id }}" data-permissions="{{ json_encode($poste->permissions ?? []) }}" data-direction="{{ $poste->direction ? '1' : '0' }}" @selected((string) old('poste_id') === (string) $poste->id)>{{ $poste->nom }}</option>
        @endforeach
      </select>
    </div>
    <div class="field"><label for="nc-mdp">Mot de passe provisoire</label><input id="nc-mdp" type="password" name="password" minlength="12" required autocomplete="new-password" placeholder="12 caractères minimum"></div>
  </div>
  <label class="small"><input type="checkbox" data-toggle-password="nc-mdp"> Afficher le mot de passe</label>
  <fieldset style="border:0;padding:0;margin:14px 0">
    <legend><strong>Accès de cette personne</strong></legend>
    <p class="small muted">Choisir un poste coche d’office ses accès habituels ; vous pouvez ensuite en cocher ou décocher. Les plannings consultables se règlent après la création (« Poste et accès »).</p>
    @foreach ($catalogue as $cle => [$libelle, $explication])
      <label style="display:flex;gap:8px;align-items:flex-start;margin:6px 0">
        <input type="checkbox" name="permissions[]" value="{{ $cle }}" @checked(in_array($cle, old('permissions', old('permissions_form') ? [] : \App\Support\Permissions::defautEmploye()), true))>
        <span><strong>{{ $libelle }}</strong><br><span class="small muted">{{ $explication }}</span></span>
      </label>
    @endforeach
  </fieldset>
  <button class="button" type="submit">Créer le compte</button>
</form>

<script>
  // Quand on change de poste, on coche les accès habituels de ce poste (modifiables avant d'enregistrer).
  document.querySelectorAll('[data-acces-form], [data-creation-form]').forEach(function (form) {
    var select = form.querySelector('[data-poste-select]');
    select.addEventListener('change', function () {
      var option = select.options[select.selectedIndex];
      var section = form.querySelector('[data-planning-section]');
      if (section) { section.hidden = option.dataset.direction !== '1'; }
      if (!option.value) { return; }
      var accordes = JSON.parse(option.dataset.permissions || '[]');
      form.querySelectorAll('input[name="permissions[]"]').forEach(function (box) {
        box.checked = accordes.indexOf(box.value) !== -1;
      });
    });
  });

  document.querySelectorAll('[data-toggle-password]').forEach(function (caseAffichage) {
    var champ = document.getElementById(caseAffichage.dataset.togglePassword);
    if (!champ) { return; }
    caseAffichage.addEventListener('change', function () {
      champ.type = caseAffichage.checked ? 'text' : 'password';
    });
  });
</script>
@endsection
