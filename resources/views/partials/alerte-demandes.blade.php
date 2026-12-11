{{-- Alerte rouge : avertit les employés connectés (accès « répondre aux demandes ») qu'une demande attend.
     Ne montre que le type et l'heure, jamais de donnée de santé. Inclure une fois, juste avant </body>, dans les layouts. --}}
@auth
@if (auth()->user()->estPersonnel() && auth()->user()->aPermission('demandes.repondre'))
<style>
  .alerte-demandes{position:fixed;inset:0;z-index:2000;display:flex;align-items:center;justify-content:center;background:rgba(0,0,0,.55);padding:16px}
  .alerte-demandes[hidden]{display:none}
  .alerte-demandes__boite{max-width:440px;width:100%;background:#fff;color:#1a1a1a;border-top:8px solid #c62828;border-radius:12px;padding:22px 24px;box-shadow:0 20px 50px rgba(0,0,0,.4)}
  .alerte-demandes__titre{margin:0 0 8px;color:#c62828;font-size:1.3rem;font-weight:700}
  .alerte-demandes__liste{margin:10px 0 16px;padding-left:18px}
  .alerte-demandes__actions{display:flex;gap:10px;flex-wrap:wrap}
</style>
<div class="alerte-demandes" data-alerte-demandes data-url="{{ route('demandes.alertes') }}" data-liste="{{ route('file-pro') }}" role="alertdialog" aria-modal="true" aria-labelledby="alerte-demandes-titre" hidden>
  <div class="alerte-demandes__boite">
    <p class="alerte-demandes__titre" id="alerte-demandes-titre"></p>
    <ul class="alerte-demandes__liste" data-alerte-liste></ul>
    <div class="alerte-demandes__actions">
      <a class="button" data-alerte-ouvrir href="{{ route('file-pro') }}">Voir les demandes</a>
      <button class="button button-secondary" type="button" data-alerte-fermer>Plus tard</button>
    </div>
  </div>
</div>
<script>
(function () {
  var boite = document.querySelector('[data-alerte-demandes]');
  if (!boite || !window.fetch) { return; }
  var titre = boite.querySelector('.alerte-demandes__titre');
  var liste = boite.querySelector('[data-alerte-liste]');
  var cle = 'alerteDemandesVues';
  var vues = [];
  try { vues = JSON.parse(sessionStorage.getItem(cle) || '[]'); } catch (e) {}
  var minuteur = null;

  function retenir(ids) {
    ids.forEach(function (id) { if (vues.indexOf(id) === -1) { vues.push(id); } });
    try { sessionStorage.setItem(cle, JSON.stringify(vues.slice(-200))); } catch (e) {}
  }

  function afficher(reponse) {
    var nouvelles = (reponse.demandes || []).filter(function (d) { return vues.indexOf(d.id) === -1; });
    if (!nouvelles.length) { return; }
    titre.textContent = reponse.total > 1 ? reponse.total + ' demandes attendent une réponse' : 'Une demande attend une réponse';
    liste.textContent = '';
    nouvelles.forEach(function (d) {
      var li = document.createElement('li');
      li.textContent = d.type + ' · reçue à ' + d.quand;
      liste.appendChild(li);
    });
    boite.querySelector('[data-alerte-ouvrir]').href = nouvelles.length === 1 ? nouvelles[0].url : boite.dataset.liste;
    boite.hidden = false;
    boite.__ids = nouvelles.map(function (d) { return d.id; });
  }

  function verifier() {
    fetch(boite.dataset.url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin', cache: 'no-store' })
      .then(function (r) {
        if (r.status === 401 || r.status === 403) { clearInterval(minuteur); return null; }
        if (!r.ok) { return null; }
        return r.json();
      })
      .then(function (json) { if (json && boite.hidden) { afficher(json); } })
      .catch(function () {});
  }

  boite.querySelector('[data-alerte-fermer]').addEventListener('click', function () {
    retenir(boite.__ids || []);
    boite.hidden = true;
  });
  boite.querySelector('[data-alerte-ouvrir]').addEventListener('click', function () { retenir(boite.__ids || []); });

  verifier();
  minuteur = setInterval(verifier, 10000);
  document.addEventListener('visibilitychange', function () { if (!document.hidden) { verifier(); } });
})();
</script>
@endif
@endauth
