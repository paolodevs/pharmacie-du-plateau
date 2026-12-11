<footer class="site-footer">
  <div class="container">
    <div class="footer-top">
      <div class="footer-brand"><a class="brand" href="{{ route('home') }}" data-transition><span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M9 2.8h6v6.1h6.1v6.2H15v6.1H9v-6.1H2.9V8.9H9V2.8Z" fill="currentColor"/><path d="M17.8 4.5c1.9.2 2.8 1.1 3 3" stroke="#f58220" stroke-width="1.2" stroke-linecap="round"/></svg></span><span class="brand-copy"><span class="brand-name">Pharmacie du Plateau</span><span class="brand-country">Bénin · « Prendre soin du vivant »</span></span></a><p class="small" style="max-width:36ch;margin-top:18px;color:var(--muted)">Pharmacie de proximité à Parakou.<br>
        {{ $horairesResume }}<br>
        @if ($prochaineGarde)
          {{ $prochaineGarde['enCours'] ? 'Garde en cours' : 'Prochaine garde' }} : du {{ $prochaineGarde['debut']->locale('fr')->isoFormat('D MMMM YYYY') }} au {{ $prochaineGarde['fin']->locale('fr')->isoFormat('D MMMM YYYY') }}
        @else
          Aucune garde programmée
        @endif
        <br> Téléphone : 01 64 05 04 05 / 01 95 13 25 30.</p><svg class="draw-line footer-route" viewBox="0 0 240 36" aria-hidden="true"><path d="M4 25c35-24 48-19 73-8s37 16 58 0 50-14 101 0" fill="none" stroke="#f58220" stroke-width="1.5" stroke-linecap="round"/></svg></div>
      <div class="footer-links"><span class="footer-title">La pharmacie</span><a href="{{ route('presentation') }}" data-transition>Présentation</a><a href="{{ route('horaires') }}" data-transition>Horaires &amp; gardes</a><a href="{{ route('catalogue') }}" data-transition>Catalogue informatif</a><a href="{{ route('miel') }}" data-transition>Le miel · produit alimentaire</a></div>
      <div class="footer-links"><span class="footer-title">Informations</span><a href="{{ route('sensibilisation') }}" data-transition>Sensibilisation</a><a href="{{ route('contact') }}" data-transition>Contact</a><a href="{{ route('mentions-legales') }}" data-transition>Mentions légales</a><a href="{{ route('confidentialite') }}" data-transition>Confidentialité</a></div>
      <div class="footer-links"><span class="footer-title">Espace client</span><a href="{{ route('login') }}" data-transition>Connexion</a></div>
    </div>
    <div class="footer-bottom"><span>© <span data-current-year></span> Pharmacie du Plateau</span><span><a href="{{ route('mentions-legales') }}" data-transition>Mentions</a> | <a href="{{ route('confidentialite') }}" data-transition>Données &amp; confidentialité</a> | <a href="{{ route('conditions') }}" data-transition>Conditions d’utilisation</a></span></div>
  </div>
</footer>
