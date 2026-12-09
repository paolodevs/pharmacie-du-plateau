@extends('layouts.app')

@section('title', 'Pharmacie du Plateau · Prendre soin du vivant')
@section('description', 'Pharmacie du Plateau au Bénin. Prendre soin du vivant : informations pratiques, horaires et
    ressources de prévention.')

@section('content')
    @verbatim
        <main id="main-content" data-page="home">
            <section class="story-track" data-story-track aria-label="Récit de la pharmacie en quatre temps">
                <div class="story-stage">
                    <article class="story-panel is-active" data-story-panel="0" aria-label="1 sur 4 :Accueil">
                        <div class="hero">
                            <div class="hero-art" aria-hidden="true"><img src="assets/images/Logo-Pharmacie.png" alt=""></div>

                            <div class="container">
                                <div class="hero-copy" data-parallax="0.08">
                                    <span class="eyebrow">Pharmacie de proximité · Bénin</span>
                                    <h1 data-split-title>Prendre soin du vivant</h1>
                                    <p class="lead">Un repère de proximité pour s’informer et trouver le bon interlocuteur.
                                        Les coordonnées et horaires sont à confirmer par la pharmacie.</p>
                                    <div class="button-row"><a class="button" @endverbatim href="{{ route('presentation') }}"@verbatim data-transition
                                            data-magnetic>Découvrir la pharmacie <svg class="button-arrow" viewBox="0 0 24 24"
                                                fill="none" stroke="currentColor" stroke-width="1.8">
                                                <path d="M4 12h15m-6-6 6 6-6 6" />
                                            </svg></a><a class="button button-secondary" @endverbatim href="{{ route('horaires') }}"@verbatim
                                            data-transition>Voir les horaires</a></div>
                                    <div class="station-status"><span
                                            class="chip chip-dark">Prochaine garde : <span data-next-duty>[à
                                                confirmer]</span></span></div>
                                </div>
                            </div>
                            <span class="hero-side-note">Une pharmacie au cœur du vivant</span>
                        </div>
                    </article>
                    <article class="story-panel" data-story-panel="1" aria-label="2 sur 4 : Un lieu de repère">
                        <div class="panel-overlay">
                        </div>
                        <div class="container">
                            <div class="panel-copy">
                                <div class="panel-topline"><span class="panel-index"></span><span>La pharmacienne titulaire</span>
                                </div>
                                <h1 class="display-title" data-split-title>Au plus près de vos besoins</h1>
                                <p class="lead">Découvrez les informations pratiques, les services confirmés et les ressources
                                    de prévention, à votre rythme.</p>
                                <div class="button-row panel-callout"><a class="button" @endverbatim href="{{ route('presentation') }}"@verbatim
                                        data-transition>Voir la présentation</a><a class="button button-secondary"
                                        @endverbatim href="{{ route('contact') }}"@verbatim data-transition>Accéder au contact</a></div>
                            </div>
                            <div class="banner-visual" aria-hidden="true">
                                <img class="hero-art" src="assets/images/La pharmacienne.jpg" alt="La pharmacienne titulaire">
                            </div>
                        </div>
                    </article>
                    <article class="story-panel" data-story-panel="2" aria-label="3 sur 4 :Services">
                        <div class="panel-image" style="background:linear-gradient(120deg,#eef7f0,#ffffff 55%,#ffe7cf);"
                            data-parallax="0.3"></div>
                        <div class="panel-overlay"></div>
                        <div class="container">
                            <div class="panel-copy">
                                <div class="panel-topline"><span class="panel-index"></span><span>La mission</span></div>
                                <h1 class="display-title" data-split-title>Quatre services pour vous accompagner</h1>
                                <p class="lead">De la délivrance d’ordonnances au suivi de la tension et de la glycémie,
                                    découvrez ce que la pharmacie vous propose.</p>
                                
                            </div>
                            <div class="hotspot-map"
                                    style="position:relative;max-width:600px;min-height:210px;margin-top:28px;">
                                    <a class="hotspot" style="left:16%;top:24%" @endverbatim href="{{ route('presentation') }}#services"@verbatim
                                        data-transition aria-label="Délivrance d’ordonnances"><span>Délivrance
                                            d’ordonnances</span></a>
                                    <a class="hotspot" style="left:70%;top:16%" @endverbatim href="{{ route('presentation') }}#services"@verbatim
                                        data-transition aria-label="Conseils pharmaceutiques"><span>Conseils
                                            pharmaceutiques</span></a>
                                    <a class="hotspot" style="left:42%;top:60%" @endverbatim href="{{ route('presentation') }}#services"@verbatim
                                        data-transition aria-label="Prise de tension"><span>Prise de tension</span></a>
                                    <a class="hotspot" style="left:83%;top:70%" @endverbatim href="{{ route('presentation') }}#services"@verbatim
                                        data-transition aria-label="Glycémie capillaire"><span>Glycémie capillaire</span></a>
                                </div>
                        </div>
                    </article>
                    <article class="story-panel" data-story-panel="3" aria-label="4 sur 4 : Informations pratiques">
                        <div class="panel-overlay"></div>
                        <div class="container">
                            <div class="station-grid">
                                <div class="panel-copy">
                                    <div class="panel-topline"><span class="panel-index">04</span><span>Votre station</span>
                                    </div>
                                    <h2 class="display-title" data-split-title>Les informations utiles, en un lieu</h2>
                                    <p class="lead">Des accès directs aux coordonnées et aux repères du quotidien. Les
                                        données restent à confirmer.</p>
                                    <div class="station-status"><span
                                            class="chip chip-dark">Prochaine garde : <span data-next-duty>[à
                                                confirmer]</span></span></div>
                                </div>
                                <div class="glass-card"><span class="eyebrow">Accès rapides</span>
                                    <div class="quick-links"><a class="quick-link" @endverbatim href="{{ route('contact') }}#telephone"@verbatim
                                            data-transition><span>Téléphone</span><span data-contact-value="phone">[à
                                                confirmer]</span></a><a class="quick-link" @endverbatim href="{{ route('contact') }}#adresse"@verbatim
                                            data-transition><span>Adresse</span><span data-contact-value="address">[à
                                                confirmer]</span></a><a class="quick-link" @endverbatim href="{{ route('contact') }}#itineraire"@verbatim
                                            data-transition><span>Itinéraire</span><span aria-hidden="true">Ouvrir le repère
                                                ↗</span></a><a class="quick-link" @endverbatim href="{{ route('horaires') }}"@verbatim
                                            data-transition><span>Horaires &amp; garde</span><span>Consulter ↗</span></a><a
                                            class="quick-link" @endverbatim href="{{ route('contact') }}"@verbatim data-transition><span>Écrire à
                                                l’équipe</span><span>Contacter ↗</span></a></div>
                                </div>
                            </div>
                        </div>
                    </article>
                    <div class="story-progress" role="progressbar" aria-label="Progression du récit" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"><i aria-hidden="true"></i><i aria-hidden="true"></i><i aria-hidden="true"></i><i aria-hidden="true"></i></div>
                </div>
            </section>
            <div class="marquee" aria-hidden="true">
                <div class="marquee-track"><span class="marquee-word">À l’écoute du vivant</span><i
                        class="marquee-dot"></i><span class="marquee-word">Au rythme du quotidien</span><i
                        class="marquee-dot"></i><span class="marquee-word">À l’écoute du vivant</span><i
                        class="marquee-dot"></i><span class="marquee-word">Au rythme du quotidien</span><i
                        class="marquee-dot"></i></div>
            </div>
            <section class="section">
                <div class="container">
                    <div class="section-heading">
                        <div><span class="eyebrow reveal">Repères pratiques</span>
                            <h2 class="reveal" data-split-title>Avant votre passage</h2>
                            <p class="reveal">Confirmez les informations directement auprès de la pharmacie. La présence de
                                l’équipe et la disponibilité d’un produit ne sont jamais garanties par le statut affiché.</p>
                        </div><a class="button button-secondary" @endverbatim href="{{ route('horaires') }}"@verbatim data-transition>Consulter horaires &amp;
                            gardes ↗</a>
                    </div>

                    <div class="card-grid two" style="margin-top:22px"><a class="surface-card reveal" @endverbatim href="{{ route('horaires') }}"@verbatim
                            data-transition data-tilt data-cursor-label><span class="card-icon" aria-hidden="true"><svg
                                    viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"
                                    stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M20 4c-9 0-15 4-15 11a5 5 0 0 0 5 5c7 0 11-6 10-16Z" />
                                    <path d="M5 19c2-4 6-7 11-10" />
                                </svg></span>
                            <h3>Horaires & garde</h3>
                            <p>Planning hebdomadaire, calendrier de garde et date de mise à jour — informations à confirmer.</p>
                            <span class="card-footer"><span>Explorer</span><span aria-hidden="true">↗</span></span>
<<<<<<< Updated upstream
                        </a><a class="surface-card reveal" @endverbatim href="{{ route('sensibilisation') }}"@verbatim data-transition data-tilt
                            data-cursor-label><img class="card-image"
                                src="/manus-storage/async-images/SwPk66Db0gi2QLQ1Q1i4Rx/image-3.webp"
                                alt="Illustration botanique décorative" loading="lazy">
=======
                        </a><a class="surface-card reveal" href="sensibilisation.html" data-transition data-tilt
                            data-cursor-label>
>>>>>>> Stashed changes
                            <span class="card-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"
                                    stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M20 4c-9 0-15 4-15 11a5 5 0 0 0 5 5c7 0 11-6 10-16Z" />
                                    <path d="M5 19c2-4 6-7 11-10" />
                                </svg>
                            </span>
                            <h3>Sensibilisation</h3>
                            <p>Informations générales de prévention. Aucun diagnostic ni aucune prescription.</p><span
                                class="card-footer"><span>Explorer</span><span aria-hidden="true">↗</span></span>
                        </a></div>
                </div>
            </section>
        </main>
    @endverbatim
@endsection

@push('page-scripts')
    <script src="{{ asset('assets/js/story.js') }}" defer></script>
@endpush
