@extends('layouts.app')

@section('title', 'Sensibilisation · Pharmacie du Plateau')
@section('description', 'Des ressources d’information générale à lire avec discernement — elles ne constituent ni un diagnostic ni une prescription.')

@section('content')
@verbatim
<<<<<<< Updated upstream
<main id="main-content" data-page="sensibilisation"><section class="page-hero" style="--page-hero-image: url('/assets/images/pharmacie/facade-enseigne.jpg')"><div class="container"><span class="eyebrow reveal">Prévention générale</span><h1 class="display-title page-title" data-split-title>Sensibilisation</h1><p class="lead reveal">Des ressources d’information générale à lire avec discernement — elles ne constituent ni un diagnostic ni une prescription.</p></div></section><nav class="breadcrumbs page-hero-breadcrumb" aria-label="Fil d’Ariane"><div class="container"><a @endverbatim href="{{ route('home') }}"@verbatim data-transition>Accueil</a><span aria-hidden="true">/</span><span>Prévention générale</span></div></nav><section class="section"><div class="container"><div class="notice notice-warning"><span class="notice-icon" aria-hidden="true">i</span><p>Les contenus de cette rubrique relèvent de la prévention générale. Ils ne remplacent pas une consultation et ne constituent ni diagnostic ni prescription.</p></div><div class="section-heading" style="margin-top:42px"><div><span class="eyebrow">À lire</span><h2>Articles de sensibilisation</h2><p>Des conseils de prévention rédigés pour le grand public.</p></div></div><div class="card-grid two"><a class="surface-card reveal" @endverbatim href="{{ route('article-prevention') }}"@verbatim data-transition data-tilt data-cursor-label><img class="card-image" src="/manus-storage/async-images/SwPk66Db0gi2QLQ1Q1i4Rx/image-3.webp" alt="Illustration botanique décorative" loading="lazy"><h3>Bien s’informer avant une consultation</h3><p>Repères généraux pour préparer ses questions et privilégier un échange avec un professionnel.</p><span class="card-footer"><span>Lire l’article</span></span></a></div></div></section><section class="section-tight" id="effet-indesirable">
<div class="container">
<div class="section-heading"><div><span class="eyebrow">Sécurité des médicaments</span><h2>Signaler un effet indésirable après l’utilisation d’un produit</h2></div></div>
<div class="content-copy reveal">
<p>Après la prise d’un médicament ou l’utilisation d’un autre produit de santé, certains signes inhabituels peuvent apparaître : éruption cutanée, démangeaisons, nausées, vertiges ou malaise. Ils ne sont pas toujours causés par le produit, mais il est important de les signaler afin qu’ils puissent être évalués.</p>
<h3>Que faire ?</h3>
<ul class="check-list" style="margin:14px 0;padding-left:1.2em;display:grid;gap:8px">
<li>En cas de réaction grave ou soudaine, comme une difficulté à respirer, un gonflement du visage ou de la gorge, ou un malaise important, demandez immédiatement une aide médicale d’urgence.</li>
<li>Pour tout autre effet inhabituel, contactez un professionnel de santé ou demandez conseil à votre pharmacien. N’interrompez pas un traitement prescrit sans avis médical, sauf consigne d’urgence.</li>
<li>Gardez l’emballage et notez le nom du produit, la dose utilisée, la date de début, les symptômes ressentis et le moment où ils sont apparus.</li>
</ul>
<p>Vous pouvez également signaler l’effet indésirable au dispositif officiel de pharmacovigilance de votre pays. La pharmacie peut vous renseigner sur la démarche à suivre et les coordonnées du service compétent.</p>
<p>Le signalement contribue à mieux surveiller la sécurité des médicaments et des autres produits de santé. Il ne remplace pas une consultation ni une prise en charge médicale.</p>
</div>
</div>
=======
<main id="main-content" data-page="sensibilisation">
<section class="page-hero"><div class="container"><span class="eyebrow reveal">Prévention générale</span><h1 class="display-title page-title" data-split-title>Sensibilisation</h1><p class="lead reveal">Des ressources d’information générale à lire avec discernement — elles ne constituent ni un diagnostic ni une prescription.</p></div></section>
<nav class="breadcrumbs page-hero-breadcrumb" aria-label="Fil d’Ariane"><div class="container"><a href="/" data-transition>Accueil</a><span aria-hidden="true">/</span><span>Prévention générale</span></div></nav>
<section class="section">
	<div class="container">
		<div class="notice notice-warning"><span class="notice-icon" aria-hidden="true">i</span><p>Les contenus de cette rubrique relèvent de la prévention générale. Ils ne remplacent pas une consultation et ne constituent ni diagnostic ni prescription.</p></div>
		<div class="section-heading" style="margin-top:42px"><div><span class="eyebrow">À lire</span><h2>Articles de sensibilisation</h2><p>Des conseils de prévention rédigés pour le grand public.</p></div></div>
		<div class="card-grid two">
			<a class="surface-card reveal" href="/article-prevention#bien-s-informer" data-transition data-tilt data-cursor-label>
				<img class="card-image" src="/assets/images/au%20comptoire.jpg" alt="" loading="lazy">
				<h3>Bien s’informer avant une consultation</h3>
				<p>Préparez vos questions et trouvez les bons interlocuteurs pour parler de votre santé.</p>
				<span class="card-footer"><span>Lire l’article</span></span>
			</a>
			<a class="surface-card reveal" href="/article-prevention#signaler-effet-indesirable" data-transition data-tilt data-cursor-label>
				<img class="card-image" src="/assets/images/sensibilisation-au-comptoire.jpg" alt="" loading="lazy">
				<h3>Reconnaître et signaler un effet indésirable</h3>
				<p>Les signes à surveiller et les démarches à suivre après l’utilisation d’un produit de santé.</p>
				<span class="card-footer"><span>Lire l’article</span></span>
			</a>
			<a class="surface-card reveal" href="/article-prevention#medicaments-inutilises" data-transition data-tilt data-cursor-label>
				<img class="card-image" src="/assets/images/au%20comptoire%202.jpg" alt="" loading="lazy">
				<h3>Rapporter les médicaments périmés ou inutilisés</h3>
				<p>Les bons gestes pour éviter les risques liés aux médicaments conservés à la maison.</p>
				<span class="card-footer"><span>Lire l’article</span></span>
			</a>
			<a class="surface-card reveal" href="/article-prevention#bons-reflexes" data-transition data-tilt data-cursor-label>
				<img class="card-image" src="/assets/images/La%20pharmacienne.jpg" alt="" loading="lazy">
				<h3>Adopter les bons réflexes avec ses médicaments</h3>
				<p>Quelques habitudes simples pour conserver et utiliser ses médicaments avec prudence.</p>
				<span class="card-footer"><span>Lire l’article</span></span>
			</a>
		</div>
	</div>
>>>>>>> Stashed changes
</section>
</main>
@endverbatim
@endsection
