@auth
@if (
    (auth()->user()->role === 'client' && auth()->user()->hasVerifiedEmail())
    || (auth()->user()->estPersonnel() && auth()->user()->aPermission('demandes.repondre'))
)
<span class="visually-hidden" data-messagerie-annonce aria-live="polite"></span>
<script>
(function () {
  var badges = document.querySelectorAll('[data-messagerie-count]');
  var annonce = document.querySelector('[data-messagerie-annonce]');
  if (!badges.length || !window.fetch) return;

  var url = @json(route('messagerie.notifications'));
  var estClient = @json(auth()->user()->role === 'client');
  var dernierMessageNonLu = null;
  var minuteur = null;

  function verifier() {
    fetch(url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin', cache: 'no-store' })
      .then(function (reponse) {
        if (reponse.status === 401 || reponse.status === 403) {
          if (minuteur !== null) window.clearInterval(minuteur);
          return null;
        }
        if (!reponse.ok) return null;
        return reponse.json();
      })
      .then(function (donnees) {
        if (!donnees) return;
        var total = Number(donnees.total_messages || 0);

        badges.forEach(function (badge) {
          badge.hidden = total === 0;
          badge.textContent = total > 99 ? '99+' : String(total);
          badge.setAttribute('aria-label', total + (total > 1 ? ' messages non lus' : ' message non lu'));
        });

        if (dernierMessageNonLu !== null && donnees.dernier_message_non_lu !== null
          && donnees.dernier_message_non_lu !== dernierMessageNonLu) {
          var message = estClient
            ? 'La pharmacie vous a envoyé un nouveau message dans la messagerie.'
            : 'Un nouveau message client attend dans la messagerie.';

          if (annonce) annonce.textContent = message;
          if (window.PlateauMotion && typeof window.PlateauMotion.showToast === 'function') {
            window.PlateauMotion.showToast(message, 'info');
          }
        }

        dernierMessageNonLu = donnees.dernier_message_non_lu;
      })
      .catch(function () {});
  }

  verifier();
  minuteur = window.setInterval(verifier, 15000);
  document.addEventListener('visibilitychange', function () {
    if (!document.hidden) verifier();
  });
})();
</script>
@endif
@endauth
