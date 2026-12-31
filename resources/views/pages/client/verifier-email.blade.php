@extends('layouts.app')

@section('title', 'Vérifier mon adresse e-mail · Pharmacie du Plateau')
@section('description', 'Vérifiez votre adresse e-mail pour accéder à votre espace client.')
@section('robots', 'noindex, nofollow')

@section('content')
<main id="main-content" data-page="verifier-email">
  <section class="section">
    <div class="narrow">
      @if (session('status'))
        <div class="notice" style="margin-bottom:20px" role="status"><span class="notice-icon">i</span><p>{{ session('status') }}</p></div>
      @endif
      <div class="form-panel">
        <h1>Vérifiez votre adresse e-mail</h1>
        <p>Confirmez l’adresse <strong>{{ auth()->user()->email }}</strong> pour accéder à votre espace client. Le lien reçu est valable 60 minutes. Si vous ne l’avez pas reçu, vous pouvez en demander un nouveau ci-dessous.</p>
        <form method="POST" action="{{ route('verification.send') }}">
          @csrf
          <button class="button" type="submit">Renvoyer le lien de vérification</button>
        </form>
        <form method="POST" action="{{ route('logout') }}" style="margin-top:15px">
          @csrf
          <button class="button button-secondary" type="submit">Se déconnecter</button>
        </form>
      </div>
    </div>
  </section>
</main>
@endsection
