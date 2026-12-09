@extends('layouts.app')

@section('title', 'Catalogue informatif · Pharmacie du Plateau')
@section('description', 'Les familles de produits proposées à la pharmacie : cosmétiques et consommables médicaux.')

@section('content')
@verbatim
<main id="main-content" data-page="catalogue"><section class="page-hero" style="--page-hero-image: url('/assets/images/catalogue/cosmetiques-vitrine.jpg')"><div class="container"><span class="eyebrow reveal">Rubriques</span><h1 class="display-title page-title" data-split-title>Catalogue informatif</h1><p class="lead reveal">Les familles de produits proposées à la pharmacie : cosmétiques et consommables médicaux.</p></div></section><nav class="breadcrumbs page-hero-breadcrumb" aria-label="Fil d’Ariane"><div class="container"><a @endverbatim href="{{ route('home') }}"@verbatim data-transition>Accueil</a><span aria-hidden="true">/</span><span>Rubriques</span></div></nav>
<section class="section section-tight">
<div class="container">
<div class="section-heading"><div><span class="eyebrow">Catégories</span><h2>Parcourir les rubriques</h2><p>Pour connaître la disponibilité d’un produit, demandez conseil à l’équipe.</p></div></div>
<div class="card-grid" style="grid-template-columns:repeat(auto-fit,minmax(280px,1fr))">
<article class="surface-card reveal">
<span class="card-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M20 4c-9 0-15 4-15 11a5 5 0 0 0 5 5c7 0 11-6 10-16Z"/><path d="M5 19c2-4 6-7 11-10"/></svg></span>
<h3>Cosmétiques</h3>
<p>La pharmacie propose des produits cosmétiques et de soins pour le visage, le corps et les cheveux. Voici quelques exemples :</p>
<ul class="check-list" style="margin:12px 0;padding-left:1.2em;display:grid;gap:6px">
<li>Savon dermatologique</li>
<li>Gel nettoyant visage</li>
<li>Lait corporel</li>
<li>Écran solaire</li>
<li>Baume à lèvres</li>
<li>Shampooing dermatologique</li>
</ul>
<p>Cette liste n’est pas complète.</p>
<img src="/assets/images/catalogue/cosmetiques-vitrine.jpg" alt="Vitrine de la pharmacie remplie de produits cosmétiques" loading="lazy" style="width:100%;height:auto;border-radius:14px;margin-bottom:14px">
</article>
<article class="surface-card reveal">
<span class="card-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M20 4c-9 0-15 4-15 11a5 5 0 0 0 5 5c7 0 11-6 10-16Z"/><path d="M5 19c2-4 6-7 11-10"/></svg></span>
<h3>Consommables médicaux stériles et non stériles</h3>
<p>La pharmacie dispose d’un large choix de consommables médicaux, stériles et non stériles. Voici quelques exemples :</p>
<ul class="check-list" style="margin:12px 0;padding-left:1.2em;display:grid;gap:6px">
<li>Masques chirurgicaux</li>
<li>Gants médicaux</li>
<li>Compresses</li>
<li>Sparadrap</li>
<li>Sérum physiologique</li>
<li>Alcool médical</li>
</ul>
<p>Cette liste n’est pas complète.</p>
<img src="/assets/images/catalogue/consommables-medicaux.jpg" alt="Consommables médicaux" loading="lazy" style="width:100%;height:auto;border-radius:14px;margin-bottom:14px">
</article>
</div>
<div class="content-copy reveal" style="margin-top:24px">
<p>Pour savoir si un produit précis est disponible, venez nous voir à la pharmacie en indiquant ce dont vous avez besoin : notre équipe vous répondra et vous conseillera.</p>
<a class="button" @endverbatim href="{{ route('contact') }}"@verbatim data-transition>Coordonnées &amp; itinéraire</a>
</div>
</div>
</section>
<section class="section section-tight"><div class="container"><div class="notice"><span class="notice-icon" aria-hidden="true">i</span><p>Aucun m&eacute;dicament n&rsquo;est vendu &agrave; distance. Pour toute question, adressez-vous directement &agrave; la pharmacie.</p></div></div></section></main>
@endverbatim
@endsection
