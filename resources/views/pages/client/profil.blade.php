@extends('layouts.app')

@section('title', 'Mon profil · Pharmacie du Plateau')
@section('description', 'Consultez et modifiez les informations de votre compte.')
@section('robots', 'noindex, nofollow')

@section('content')
<main id="main-content" data-page="profil">
  <section class="page-hero">
    <div class="container">
      <div class="breadcrumbs">
        <a href="{{ route('home') }}" data-transition>Accueil</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('espace-client') }}" data-transition>Espace client</a>
        <span aria-hidden="true">/</span>
        <span>Mon profil</span>
      </div>
      <span class="eyebrow reveal">Mon compte</span>
      <h1 class="display-title page-title" data-split-title>Mon profil</h1>
      <p class="lead reveal">Les informations de votre compte.</p>
    </div>
  </section>
  <section class="section">
    <div class="narrow">
      @if (session('status'))
        <div class="notice" style="margin-bottom:20px" role="status"><span class="notice-icon">i</span><p>{{ session('status') }}</p></div>
      @endif
      @if ($errors->any())
        <div class="notice notice-danger" style="margin-bottom:20px" role="alert"><span class="notice-icon">!</span><p>{{ $errors->first() }}</p></div>
      @endif

      @if ($user->estPersonnel())
        <div class="form-panel">
          <div class="field"><span class="muted small">Nom</span><p><strong>{{ $user->name }}</strong></p></div>
          <div class="field"><span class="muted small">Adresse e-mail</span><p><strong>{{ $user->email }}</strong></p></div>
          <p class="small muted">Les informations d’un compte du personnel sont gérées par l’administratrice.</p>
          <p><a class="button button-secondary" href="{{ route('password.edit') }}" data-transition>Changer mon mot de passe</a></p>
          <form method="POST" action="{{ route('logout') }}">@csrf<button class="button button-secondary" type="submit">Me déconnecter</button></form>
        </div>
<<<<<<< Updated upstream
      @else
        <form class="form-panel" method="POST" action="{{ route('profil.update') }}">
=======
        <div class="field">
          <span class="muted small">Adresse e-mail</span>
          <p><strong>{{ auth()->user()->email }}</strong></p>
        </div>
        <p class="small muted">Pour modifier ces informations ou supprimer votre compte, contactez la pharmacie au 01 64 05 04 05 ou directement au comptoir.</p>
        <form method="POST" action="/deconnexion">
>>>>>>> Stashed changes
          @csrf
          @method('PUT')
          <div class="field"><label for="pf-name">Nom et prénom</label><input id="pf-name" name="name" value="{{ old('name', $user->name) }}" autocomplete="name" required maxlength="255"></div>
          <div class="field"><label for="pf-email">Adresse e-mail</label><input id="pf-email" name="email" type="email" value="{{ old('email', $user->email) }}" autocomplete="email" required maxlength="255"></div>
          <div class="field"><label for="pf-mdp">Mot de passe actuel <span class="small muted">(seulement pour changer l’adresse e-mail)</span></label><input id="pf-mdp" name="current_password" type="password" autocomplete="current-password"></div>
          <button class="button" type="submit">Enregistrer</button>
        </form>

        <div class="form-panel" style="margin-top:20px">
          <h2 style="font-size:1.3rem">Mot de passe</h2>
          <p><a class="button button-secondary" href="{{ route('password.edit') }}" data-transition>Changer mon mot de passe</a></p>
          <form method="POST" action="{{ route('logout') }}">@csrf<button class="button button-secondary" type="submit">Me déconnecter</button></form>
        </div>

        <details class="form-panel" style="margin-top:20px">
          <summary><strong>Supprimer mon compte</strong></summary>
          <p style="margin-top:12px">Vous ne pourrez plus vous connecter avec ce compte. Pour la sécurité et la traçabilité de la pharmacie, votre nom, votre adresse e-mail et l’historique de vos commandes et demandes sont conservés à l’écart pendant une durée limitée, puis effacés (voir la <a href="{{ route('confidentialite') }}" target="_blank" rel="noopener">politique de confidentialité</a>). Vous pourrez ensuite créer un nouveau compte avec la même adresse e-mail.</p>
          <form method="POST" action="{{ route('profil.destroy') }}" onsubmit="return confirm('Supprimer définitivement votre compte ? Cette action est irréversible.');">
            @csrf
            @method('DELETE')
            <div class="field"><label for="pf-suppr">Votre mot de passe, pour confirmer</label><input id="pf-suppr" name="mot_de_passe_suppression" type="password" autocomplete="current-password" required></div>
            <button class="button" type="submit">Supprimer mon compte</button>
          </form>
        </details>
      @endif
    </div>
  </section>
</main>
@endsection
