{{-- Alerte de file : avertit le personnel habilité des demandes ou commandes en attente. --}}
@auth
@if (auth()->user()->estPersonnel() && (auth()->user()->aPermission('demandes.repondre') || auth()->user()->aPermission('catalogue.gerer')))
<style>
  .alerte-demandes{position:fixed;inset:0;z-index:2000;display:flex;align-items:center;justify-content:center;background:rgba(0,0,0,.55);padding:16px}
  .alerte-demandes[hidden]{display:none}
  .alerte-demandes__boite{max-width:440px;width:100%;background:#fff;color:#1a1a1a;border-top:8px solid #c62828;border-radius:12px;padding:22px 24px;box-shadow:0 20px 50px rgba(0,0,0,.4)}
  .alerte-demandes__titre{margin:0 0 8px;color:#c62828;font-size:1.3rem;font-weight:700}
  .alerte-demandes__liste{margin:10px 0 16px;padding-left:18px}
  .alerte-demandes__actions{display:flex;gap:10px;flex-wrap:wrap}
  .alerte-demandes__boite--nouvelle{animation:alerte-demandes-pulse 1.1s ease-in-out 3}
  @keyframes alerte-demandes-pulse{50%{box-shadow:0 0 0 8px rgba(198,40,40,.28),0 20px 50px rgba(0,0,0,.4)}}
  .alerte-demandes__persistante{position:fixed;right:18px;bottom:18px;z-index:1999;display:inline-flex;align-items:center;gap:9px;padding:14px 18px;border:2px solid #fff;border-radius:999px;background:#c62828;color:#fff;font:inherit;font-weight:800;text-decoration:none;box-shadow:0 8px 26px rgba(100,0,0,.42);animation:alerte-demandes-clignote .85s ease-in-out infinite}
  .alerte-demandes__persistante[hidden]{display:none}
  .alerte-demandes__persistante:focus-visible{outline:3px solid #ffbf47;outline-offset:3px}
  .alerte-commandes{position:fixed;right:18px;bottom:76px;z-index:1999;display:inline-flex;align-items:center;gap:9px;padding:14px 18px;border:2px solid #fff;border-radius:999px;background:#8b5e00;color:#fff;font:inherit;font-weight:800;text-decoration:none;box-shadow:0 8px 26px rgba(80,50,0,.4)}
  .alerte-commandes[hidden]{display:none}
  .alerte-commandes:focus-visible{outline:3px solid #ffbf47;outline-offset:3px}
  @keyframes alerte-demandes-clignote{50%{background:#8e0000;box-shadow:0 0 0 7px rgba(198,40,40,.25),0 8px 26px rgba(100,0,0,.42)}}
  @media(prefers-reduced-motion:reduce){.alerte-demandes__boite--nouvelle{animation:none}}
  @media(max-width:600px){.alerte-demandes__persistante{right:12px;bottom:12px;max-width:calc(100vw - 24px);font-size:.9rem}.alerte-commandes{right:12px;bottom:68px;max-width:calc(100vw - 24px);font-size:.9rem}}
  @media(prefers-reduced-motion:reduce){.alerte-demandes__persistante{animation:none}}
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
<a class="alerte-demandes__persistante" data-alerte-persistante href="{{ route('file-pro') }}" aria-live="assertive" hidden></a>
<a class="alerte-commandes" data-alerte-commandes href="{{ route('admin-commandes-miel') }}" aria-live="polite" hidden></a>
<script>
(function () {
  var boite = document.querySelector('[data-alerte-demandes]');
  if (!boite || !window.fetch) { return; }
  var titre = boite.querySelector('.alerte-demandes__titre');
  var liste = boite.querySelector('[data-alerte-liste]');
  var cle = 'alerteDemandesVuesV3';
  var cleAlarme = 'alerteDemandesAlarmeV1';
  var boutonPersistant = document.querySelector('[data-alerte-persistante]');
  var boutonCommandes = document.querySelector('[data-alerte-commandes]');
  var vues = [];
  var etatAlarme = { demandes: [], sonActif: false, fenetreOuverte: false };
  try {
    vues = JSON.parse(sessionStorage.getItem(cle) || '[]');
    etatAlarme = Object.assign(etatAlarme, JSON.parse(sessionStorage.getItem(cleAlarme) || '{}'));
  } catch (e) {}
  var minuteur = null;
  var minuteurSon = null;
  var audioContext = null;
  var audioDeverrouille = false;
  var sonEnAttente = false;

  function sauvegarderEtat() {
    try { sessionStorage.setItem(cleAlarme, JSON.stringify(etatAlarme)); } catch (e) {}
    actualiserBoutonPersistant();
  }

  function actualiserBoutonPersistant() {
    if (!boutonPersistant) return;
    var nombre = etatAlarme.demandes.length;
    boutonPersistant.hidden = nombre === 0;
    boutonPersistant.textContent = nombre === 1 ? '⚠ 1 demande à traiter' : '⚠ ' + nombre + ' demandes à traiter';
    boutonPersistant.setAttribute('aria-label', nombre === 1 ? 'Une demande reste à traiter. Ouvrir la file des demandes.' : nombre + ' demandes restent à traiter. Ouvrir la file des demandes.');
  }

  function retenir(ids) {
    ids.forEach(function (id) { if (vues.indexOf(id) === -1) { vues.push(id); } });
    try { sessionStorage.setItem(cle, JSON.stringify(vues.slice(-200))); } catch (e) {}
  }

  function afficher(demandes) {
    if (!demandes.length) return;
    titre.textContent = demandes.length > 1 ? demandes.length + ' demandes attendent une réponse' : 'Une demande attend une réponse';
    liste.textContent = '';
    demandes.forEach(function (d) {
      var li = document.createElement('li');
      li.textContent = d.type + ' · reçue à ' + d.quand;
      liste.appendChild(li);
    });
    boite.querySelector('[data-alerte-ouvrir]').href = demandes.length === 1 ? demandes[0].url : boite.dataset.liste;
    boite.hidden = false;
    boite.querySelector('.alerte-demandes__boite').classList.add('alerte-demandes__boite--nouvelle');
    boite.__ids = demandes.map(function (d) { return d.id; });
    retenir(boite.__ids);
  }

  function ajouterNouvelles(demandes) {
    var nouvelles = demandes.filter(function (demande) {
      return vues.indexOf(demande.id) === -1 && !etatAlarme.demandes.some(function (existante) { return existante.id === demande.id; });
    });
    if (!nouvelles.length) return;
    etatAlarme.demandes = etatAlarme.demandes.concat(nouvelles);
    etatAlarme.sonActif = true;
    etatAlarme.fenetreOuverte = true;
    retenir(nouvelles.map(function (demande) { return demande.id; }));
    sauvegarderEtat();
    afficher(etatAlarme.demandes);
    demarrerAlarmeSonore();
  }

  function verifier() {
    fetch(boite.dataset.url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin', cache: 'no-store' })
      .then(function (r) {
        if (r.status === 401 || r.status === 403) { clearInterval(minuteur); return null; }
        if (!r.ok) { return null; }
        return r.json();
      })
      .then(function (json) {
        if (!json) { return; }
        var demandesActives = json.demandes || [];
        ajouterNouvelles(demandesActives);
        synchroniserDemandesActives(demandesActives);
        actualiserCommandes(json);
      })
      .catch(function () {});
  }

  function synchroniserDemandesActives(demandesActives) {
    var idsActifs = demandesActives.map(function (demande) { return Number(demande.id); });
    etatAlarme.demandes = etatAlarme.demandes.filter(function (demande) {
      return idsActifs.indexOf(Number(demande.id)) !== -1;
    });

    if (!etatAlarme.demandes.length) {
      etatAlarme.sonActif = false;
      etatAlarme.fenetreOuverte = false;
      arreterAlarmeSonore();
      boite.hidden = true;
    } else if (etatAlarme.fenetreOuverte) {
      afficher(etatAlarme.demandes);
    }

    sauvegarderEtat();
  }

  function actualiserCommandes(json) {
    if (!boutonCommandes) return;
    var nombre = Number(json.total_commandes || 0);
    boutonCommandes.hidden = nombre === 0;
    boutonCommandes.textContent = nombre === 1 ? '1 commande de miel en attente' : nombre + ' commandes de miel en attente';
  }

  function jouerSequence() {
    if (!audioContext || audioContext.state !== 'running') { sonEnAttente = true; return; }
    sonEnAttente = false;
    var debut = audioContext.currentTime + 0.03;
    [740, 988, 740, 988].forEach(function (frequence, index) {
      var instant = debut + index * 0.24;
      var oscillateur = audioContext.createOscillator();
      var gain = audioContext.createGain();
      oscillateur.type = 'sine';
      oscillateur.frequency.value = frequence;
      gain.gain.setValueAtTime(0.0001, instant);
      gain.gain.exponentialRampToValueAtTime(0.24, instant + 0.025);
      gain.gain.exponentialRampToValueAtTime(0.0001, instant + 0.19);
      oscillateur.connect(gain);
      gain.connect(audioContext.destination);
      oscillateur.start(instant);
      oscillateur.stop(instant + 0.2);
    });
  }

  function demarrerAlarmeSonore() {
    if (!etatAlarme.sonActif) return;
    if (!audioDeverrouille) { sonEnAttente = true; return; }
    if (minuteurSon !== null) return;
    sonEnAttente = false;
    jouerSequence();
    minuteurSon = setInterval(jouerSequence, 1600);
  }

  function arreterAlarmeSonore() {
    if (minuteurSon !== null) clearInterval(minuteurSon);
    minuteurSon = null;
    sonEnAttente = false;
  }

  function acquitterSon() {
    etatAlarme.sonActif = false;
    etatAlarme.fenetreOuverte = false;
    boite.hidden = true;
    arreterAlarmeSonore();
    sauvegarderEtat();
    retenir(boite.__ids || []);
  }

  function deverrouillerAudio() {
    if (audioDeverrouille) return;
    var AudioContext = window.AudioContext || window.webkitAudioContext;
    if (!AudioContext) return;
    try {
      audioContext = audioContext || new AudioContext();
      audioContext.resume().then(function () {
        audioDeverrouille = audioContext.state === 'running';
        if (audioDeverrouille) {
          window.removeEventListener('pointerdown', deverrouillerAudio, true);
          window.removeEventListener('keydown', deverrouillerAudio, true);
          if (sonEnAttente && etatAlarme.sonActif) demarrerAlarmeSonore();
        }
      }).catch(function () {});
    } catch (e) {}
  }

  window.addEventListener('pointerdown', deverrouillerAudio, true);
  window.addEventListener('keydown', deverrouillerAudio, true);

  boite.querySelector('[data-alerte-fermer]').addEventListener('click', function () {
    boite.hidden = true;
    etatAlarme.fenetreOuverte = false;
    sauvegarderEtat();
    boite.querySelector('.alerte-demandes__boite').classList.remove('alerte-demandes__boite--nouvelle');
  });

  boite.querySelector('[data-alerte-ouvrir]').addEventListener('click', acquitterSon);
  if (boutonPersistant) boutonPersistant.addEventListener('click', acquitterSon);

  function retirerDemandesTraitees() {
    if (!document.querySelector('[data-file-pro]')) return;
    var traitees = Array.prototype.map.call(document.querySelectorAll('[data-demande-traitee]'), function (ligne) {
      return Number(ligne.dataset.demandeTraitee);
    });
    if (!traitees.length) return;
    etatAlarme.demandes = etatAlarme.demandes.filter(function (demande) { return traitees.indexOf(Number(demande.id)) === -1; });
    if (!etatAlarme.demandes.length) {
      etatAlarme.sonActif = false;
      etatAlarme.fenetreOuverte = false;
      arreterAlarmeSonore();
      boite.hidden = true;
    } else if (etatAlarme.fenetreOuverte) {
      afficher(etatAlarme.demandes);
    }
    sauvegarderEtat();
  }

  retirerDemandesTraitees();
  actualiserBoutonPersistant();
  if (etatAlarme.fenetreOuverte && etatAlarme.demandes.length) afficher(etatAlarme.demandes);
  if (etatAlarme.sonActif) demarrerAlarmeSonore();
  verifier();
  minuteur = setInterval(verifier, 10000);
  document.addEventListener('visibilitychange', function () {
    if (!document.hidden) {
      verifier();
      if (etatAlarme.sonActif && audioContext && audioContext.state !== 'running') {
        audioContext.resume().then(demarrerAlarmeSonore).catch(function () {});
      }
    }
  });
})();
</script>
@endif
@endauth
