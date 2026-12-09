@extends('layouts.app')

@section('title', 'Horaires & jours de garde · Pharmacie du Plateau')
@section('description', 'Horaires d’ouverture de la Pharmacie du Plateau à Parakou et calendrier des semaines de garde.')

@php
    $jours = [1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi', 4 => 'Jeudi', 5 => 'Vendredi', 6 => 'Samedi', 7 => 'Dimanche'];
    $heure = function ($t) {
        $c = \Carbon\Carbon::parse($t);
        return $c->minute ? $c->format('G \h i') : $c->format('G \h');
    };
    $date = fn ($d) => \Carbon\Carbon::parse($d)->locale('fr')->translatedFormat('j F Y');
@endphp

@section('content')
<main id="main-content" data-page="horaires">
  <section class="page-hero" style="--page-hero-image: url('/assets/images/catalogue/équipes au comptoire.jpg')">
    <div class="container">
      <span class="eyebrow reveal">Informations pratiques</span>
      <h1 class="display-title page-title" data-split-title>Horaires & jours de garde</h1>
      <p class="lead reveal">Ouverts du lundi au samedi, et 24 h sur 24 pendant la semaine de garde.</p>
    </div>
  </section>
  <nav class="breadcrumbs page-hero-breadcrumb" aria-label="Fil d’Ariane"><div class="container"><a href="{{ route('home') }}" data-transition>Accueil</a><span aria-hidden="true">/</span><span>Informations pratiques</span></div></nav>
  <section class="section">
    <div class="container">
      <div class="section-heading" style="margin-top:42px">
        <div>
          <span class="eyebrow">Semaine type</span>
          <h2>Horaires d’ouverture</h2>
          <p>Hors semaine de garde.</p>
        </div>
      </div>
      <div class="data-table-wrap">
        <table class="data-table">
          <caption class="visually-hidden">Horaires d’ouverture de la pharmacie</caption>
          <thead>
            <tr>
              <th scope="col">Jour</th>
              <th scope="col">Horaires</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($horaires as $h)
              <tr>
                <th scope="row">{{ $jours[$h->jour] ?? '' }}</th>
                <td>
                  @if ($h->ouvert && $h->ouverture && $h->fermeture)
                    {{ $heure($h->ouverture) }} – {{ $heure($h->fermeture) }}
                  @else
                    Fermé
                  @endif
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="2">Les horaires seront bientôt affichés. Appelez le 01 64 05 04 05.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>

      <div class="card-grid two" style="margin-top:22px">
        <article class="surface-card">
          @if ($enCours)
            <span class="eyebrow">Garde en cours</span>
            <h3>Du {{ $date($enCours->debut) }} au {{ $date($enCours->fin) }}</h3>
            <p>La pharmacie est ouverte 24 h sur 24, 7 jours sur 7.</p>
          @elseif ($prochaine)
            <span class="eyebrow">Prochaine garde</span>
            <h3>Du {{ $date($prochaine->debut) }} au {{ $date($prochaine->fin) }}</h3>
            <p>La pharmacie sera ouverte 24 h sur 24, 7 jours sur 7.</p>
          @else
            <span class="eyebrow">Prochaine garde</span>
            <h3>Date à venir</h3>
            <p>Le prochain calendrier de garde sera bientôt publié. Appelez le 01 64 05 04 05 pour vous renseigner.</p>
          @endif
        </article>
        <article class="surface-card">
          <span class="eyebrow">Calendrier des gardes</span>
          @if ($gardes->isNotEmpty())
            <ul>
              @foreach ($gardes as $g)
                <li>Du {{ $date($g->debut) }} au {{ $date($g->fin) }}</li>
              @endforeach
            </ul>
          @else
            <p>Aucune garde n’est programmée pour le moment.</p>
          @endif
        </article>
      </div>

      <div class="notice notice-warning" style="margin-top:18px">
        <span class="notice-icon" aria-hidden="true">i</span>
        <p>Le calendrier des gardes est fourni par l’Ordre des pharmaciens. En cas de doute avant de vous déplacer, appelez le 01 64 05 04 05. En cas d’urgence médicale, appelez les services d’urgence ou rendez-vous au centre de santé le plus proche.</p>
      </div>
    </div>
  </section>
</main>
@endsection