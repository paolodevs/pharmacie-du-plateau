@extends('layouts.app')

@section('title', 'La pharmacie · Pharmacie du Plateau')
@section('description', 'Pharmacie du Plateau, officine de Parakou (Bénin) inaugurée en décembre 2016 : mission, vision,
    politique qualité et valeurs.')

@section('content')
    @verbatim
        <main id="main-content" data-page="presentation">
            <section class="page-hero" style="--page-hero-image: url('/assets/images/pharmacie/facade-vue-large.jpg')">
                <div class="container">
                    <span class="eyebrow reveal">Présentation</span>
                    <h1 class="display-title page-title" data-split-title>La pharmacie</h1>
                    <p class="lead reveal">Une officine de proximité à Parakou, au service de la santé de ses patients
                        depuis 2016.</p>
                </div>
            </section>
            <nav class="breadcrumbs page-hero-breadcrumb" aria-label="Fil d’Ariane">
                <div class="container"><a @endverbatim href="{{ route('home') }}"@verbatim data-transition>Accueil</a><span aria-hidden="true">/</span><span>Présentation</span></div>
            </nav>
            <section class="section">
                <div class="container">
                    <div class="product-layout">
                        <div class="content-copy reveal">
                            <span class="eyebrow">Notre histoire</span>
                            <h2>Une officine ouverte à Parakou depuis décembre 2016</h2>
                            <p>La Pharmacie du Plateau est une officine inaugurée en décembre 2016. Sa mission : veiller à la
                                bonne santé des patients en assurant leur accessibilité aux médicaments et produits de qualité,
                                et contribuer ainsi activement à la santé publique en encadrant le bon usage des médicaments.
                            </p>
                            <p><strong>Notre vision :</strong> incarner l’excellence pharmaceutique par un accompagnement
                                humain, personnalisé et hautement professionnel.</p>
                            <p><strong>Adresse :</strong> <span data-contact-value="address">Rue de l’OPT, Dokparou-Est,
                                    Parakou</span>.</p>
                            <a class="button" @endverbatim href="{{ route('contact') }}"@verbatim data-transition>Coordonnées &amp; itinéraire</a>
                        </div>
                        <div class="glass-card reveal">
                            <span class="eyebrow">Notre politique qualité</span>
                            <ul class="check-list" style="margin:14px 0 0;padding-left:1.2em;display:grid;gap:8px">
                                <li>La dispensation sécurisée des médicaments</li>
                                <li>Le conseil personnalisé</li>
                                <li>Le soutien du parcours de soin</li>
                                <li>La prévention et le dépistage</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </section>
            <section class="section-tight">
                <div class="container">
                    <div class="section-heading">
                        <div><span class="eyebrow">Nos activités</span>
                            <h2>Les activités de notre pharmacie</h2>
                        </div>
                    </div>
                    <div class="content-copy reveal">
                        <p>Notre pharmacie vous accompagne au quotidien dans la prévention et la prise en charge de vos besoins
                            de santé. Nous assurons la délivrance de médicaments sur ordonnance et le conseil pour les produits
                            disponibles sans ordonnance, dans le respect de la réglementation en vigueur.</p>
                        <p>Nous vous orientons également dans le choix de produits de santé, de soins dermocaustiques, de
                            matériel médical et de consommables. Vous pouvez aussi bénéficier de conseils de prévention et
                            d’informations sur le bon usage des traitements, ainsi que de la prise de tension et de la mesure de
                            la glycémie capillaire.</p>
                        <p>Notre équipe est à votre écoute pour répondre à vos questions et vous diriger vers un professionnel
                            de santé lorsque votre situation le nécessite.</p>
                    </div>
                </div>
            </section>
            <section class="section-tight">
                <div class="container">
                    <div class="section-heading">
                        <div><span class="eyebrow">Nos valeurs</span>
                            <h2>Ce qui guide notre travail</h2>
                        </div>
                    </div>
                    <div class="card-grid" style="grid-template-columns:repeat(auto-fit,minmax(210px,1fr))">
                        <article class="surface-card reveal" style="min-height:0">
                            <h3>L’intégrité</h3>
                        </article>
                        <article class="surface-card reveal" style="min-height:0">
                            <h3>La responsabilité</h3>
                        </article>
                        <article class="surface-card reveal" style="min-height:0">
                            <h3>L’impartialité</h3>
                        </article>
                        <article class="surface-card reveal" style="min-height:0">
                            <h3>La confidentialité</h3>
                        </article>
                    </div>
                </div>
            </section>
            <section class="section-tight" id="services" style="scroll-margin-top:90px">
                <div class="container">
                    <div class="section-heading">
                        <div>
                            <span class="eyebrow">Services</span>
                            <h2>Ce que la pharmacie vous propose</h2>
                            <p>Quatre services disponibles du lundi au samedi de 8 h à 22 h, et 24 h sur 24 pendant la semaine
                                de garde. </p>
                        </div>
                    </div>
                    <div class="card-grid" style="grid-template-columns:repeat(auto-fit,minmax(240px,1fr))">
                        <article class="surface-card reveal" data-tilt>
                            <span class="card-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M20 4c-9 0-15 4-15 11a5 5 0 0 0 5 5c7 0 11-6 10-16Z" />
                                    <path d="M5 19c2-4 6-7 11-10" />
                                </svg></span>
                            <h3>Délivrance d’ordonnances</h3>
                            <p>Remise de médicaments avec ordonnance, selon la réglementation.</p>

                        </article>
                        <article class="surface-card reveal" data-tilt>
                            <span class="card-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M20 4c-9 0-15 4-15 11a5 5 0 0 0 5 5c7 0 11-6 10-16Z" />
                                    <path d="M5 19c2-4 6-7 11-10" />
                                </svg></span>
                            <h3>Conseils pharmaceutiques</h3>
                            <p>Conseils sur le bon usage des médicaments et la santé au quotidien.</p>

                        </article>
                        <article class="surface-card reveal" data-tilt>
                            <span class="card-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M20 4c-9 0-15 4-15 11a5 5 0 0 0 5 5c7 0 11-6 10-16Z" />
                                    <path d="M5 19c2-4 6-7 11-10" />
                                </svg></span>
                            <h3>Prise de tension</h3>
                            <p>Suivi de la tension en vue d’une orientation pour une bonne prise en charge.</p>
                            <span class="card-footer"><span>Tarif : 200 FCFA</span></span>
                        </article>
                        <article class="surface-card reveal" data-tilt>
                            <span class="card-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M20 4c-9 0-15 4-15 11a5 5 0 0 0 5 5c7 0 11-6 10-16Z" />
                                    <path d="M5 19c2-4 6-7 11-10" />
                                </svg></span>
                            <h3>Mesure de la glycémie capillaire</h3>
                            <p>Suivi de la glycémie en vue d’une orientation pour une bonne prise en charge.</p>
                            <span class="card-footer"><span>Tarif : 500 FCFA</span></span>
                        </article>
                    </div>

                </div>
            </section>
        </main>
    @endverbatim
@endsection
