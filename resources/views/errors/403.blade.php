@extends('layouts.app')

@section('title', '403 · Accès refusé | Pharmacie du Plateau')
@section('description', 'Vous n’avez pas l’autorisation d’ouvrir cette page.')
@section('robots', 'noindex, nofollow')

@section('content')
<main id="main-content" class="section">
    <div class="narrow" style="text-align:center">
        <span class="eyebrow">Erreur HTTP 403</span>
        <h1 class="display-title page-title">Accès refusé</h1>
        <p class="lead">Vous n’avez pas l’autorisation d’ouvrir cette page. Si vous pensez qu’il s’agit d’une erreur, contactez la pharmacie.</p>
        <a class="button" href="{{ route('home') }}">Retour à l’accueil</a>
    </div>
</main>
@endsection
