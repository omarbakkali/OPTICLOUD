/* OPTI CLOUD PRO — comportements communs (aucune dépendance à part Bootstrap) */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

  /* Menu latéral (mobile) */
  var side = $('#sidebar'), back = $('#backdrop'), menuBtn = $('#menuBtn');
  function toggleMenu(open) { if (!side) return; side.classList.toggle('open', open); if (back) back.classList.toggle('show', open); }
  if (menuBtn) menuBtn.addEventListener('click', function () { toggleMenu(!side.classList.contains('open')); });
  if (back) back.addEventListener('click', function () { toggleMenu(false); });

  /* Validation Bootstrap côté navigateur (le serveur revalide toujours) */
  $$('form.needs-validation').forEach(function (f) {
    f.addEventListener('submit', function (ev) {
      if (!f.checkValidity()) { ev.preventDefault(); ev.stopPropagation(); }
      f.classList.add('was-validated');
    });
  });

  /* Champs d'identifiant en majuscules */
  $$('[data-upper]').forEach(function (i) { i.addEventListener('input', function () { var p = i.selectionStart; i.value = i.value.toUpperCase(); i.setSelectionRange(p, p); }); });

  /* Afficher / masquer un mot de passe */
  $$('[data-toggle-pw]').forEach(function (b) {
    b.addEventListener('click', function () {
      var i = $(b.getAttribute('data-toggle-pw')); if (!i) return;
      i.type = i.type === 'password' ? 'text' : 'password';
      b.firstElementChild.className = 'bi ' + (i.type === 'password' ? 'bi-eye' : 'bi-eye-slash');
    });
  });

  /* Les messages de succès disparaissent seuls */
  $$('.alert.flash.alert-success').forEach(function (a) { setTimeout(function () { if (window.bootstrap) bootstrap.Alert.getOrCreateInstance(a).close(); }, 5000); });

  /* Fenêtre de confirmation de suppression */
  var del = $('#delModal');
  if (del) del.addEventListener('show.bs.modal', function (ev) {
    var b = ev.relatedTarget;
    $('#delLabel').textContent = b.getAttribute('data-label');
    $('#delForm').action = 'supprimer.php?id=' + encodeURIComponent(b.getAttribute('data-id'));
  });

  /* Recherche / filtres / tri / pagination instantanés : on recharge uniquement #list-area */
  var live = $('form[data-live]'), timer = null, ctrl = null;
  function load(url, push) {
    var area = $('#list-area'); if (!area) { location.href = url; return; }
    if (ctrl) ctrl.abort();
    ctrl = window.AbortController ? new AbortController() : null;
    area.classList.add('is-loading');
    fetch(url, { credentials: 'same-origin', signal: ctrl ? ctrl.signal : undefined, headers: { 'X-Requested-With': 'fetch' } })
      .then(function (r) { if (r.redirected && /login\.php/.test(r.url)) { location.href = r.url; throw 0; } return r.text(); })
      .then(function (html) {
        var doc = new DOMParser().parseFromString(html, 'text/html'), neu = doc.querySelector('#list-area');
        if (!neu) { location.href = url; return; }
        area.innerHTML = neu.innerHTML; area.classList.remove('is-loading');
        if (push !== false) history.replaceState(null, '', url);
      })
      .catch(function (e) { if (e !== 0 && !(e && e.name === 'AbortError')) location.href = url; });
  }
  function formUrl() {
    var p = new URLSearchParams(new FormData(live)); p.delete('p');
    var s = p.toString(); return location.pathname + (s ? '?' + s : '');
  }
  if (live) {
    live.addEventListener('input', function (e) { if (e.target.type === 'search' || e.target.type === 'text') { clearTimeout(timer); timer = setTimeout(function () { load(formUrl()); }, 300); } });
    live.addEventListener('change', function (e) { if (e.target.tagName === 'SELECT' || e.target.type === 'date') load(formUrl()); });
    live.addEventListener('submit', function (e) { e.preventDefault(); load(formUrl()); });
  }
  document.addEventListener('click', function (e) {
    var a = e.target.closest('#list-area a[data-ajax]');
    if (!a || a.getAttribute('href') === '#' || e.ctrlKey || e.metaKey) return;
    e.preventDefault(); load(a.getAttribute('href'));
    var top = $('.toolbar'); if (top) top.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  });

  /* Nouveau mouvement de stock : motifs selon le type, stock restant, quantité maximale en sortie */
  var mvForm = $('#mvForm');
  if (mvForm) {
    var prod = $('#produit'), qty = $('#quantite'), motif = $('#motif'), info = $('#stockInfo'), fb = $('#qtyFeedback');
    var motifs = JSON.parse(motif.getAttribute('data-motifs')), cur = motif.getAttribute('data-current');
    var mvVal = function () { return ($('input[name=mv]:checked') || {}).value || 'entree'; };
    function fillMotifs() {
      var keep = motif.value || cur; motif.innerHTML = '<option value="">— Choisir un motif —</option>';
      motifs[mvVal()].forEach(function (m) { var o = document.createElement('option'); o.value = o.textContent = m; if (m === keep) o.selected = true; motif.appendChild(o); });
    }
    function refresh() {
      var o = prod.options[prod.selectedIndex], mv = mvVal(), q = parseInt(qty.value, 10) || 0;
      qty.setCustomValidity(''); info.classList.remove('bad');
      if (!o || !o.value) { info.hidden = true; return; }
      var s = parseInt(o.getAttribute('data-stock'), 10), after = mv === 'entree' ? s + q : s - q;
      info.hidden = false;
      info.innerHTML = '<i class="bi bi-info-circle me-2"></i>Stock actuel : <strong>' + s + '</strong>' + (q && after >= 0 ? ' → après le mouvement : <strong>' + after + '</strong>' : '');
      if (mv === 'sortie') {
        qty.max = s;
        if (q > s) { var m = 'Stock insuffisant : ' + s + ' disponible(s).'; qty.setCustomValidity(m); fb.textContent = m; info.classList.add('bad'); info.innerHTML += ' — <strong>quantité supérieure au stock disponible</strong>'; }
        else fb.textContent = 'Quantité entière ≥ 1.';
        if (s < 1) { qty.setCustomValidity('Ce produit est en rupture : aucune sortie possible.'); fb.textContent = 'Produit en rupture : aucune sortie possible.'; info.classList.add('bad'); info.innerHTML = '<i class="bi bi-info-circle me-2"></i>Ce produit est <strong>en rupture</strong> : aucune sortie possible.'; }
      } else { qty.removeAttribute('max'); fb.textContent = 'Quantité entière ≥ 1.'; }
    }
    $$('input[name=mv]').forEach(function (r) { r.addEventListener('change', function () { fillMotifs(); refresh(); }); });
    prod.addEventListener('change', refresh); qty.addEventListener('input', refresh);
    fillMotifs(); refresh();
  }

  /* Graphiques du tableau de bord */
  if (window.Chart && window.OC_CHARTS) {
    var D = window.OC_CHARTS;
    Chart.defaults.font.family = 'Inter, "Segoe UI", system-ui, sans-serif'; Chart.defaults.font.size = 12; Chart.defaults.color = '#5b6d85';
    var empty = function (id, msg) { var c = document.getElementById(id); c.parentNode.innerHTML = '<div class="chart-empty text-muted"><i class="bi bi-bar-chart fs-1 d-block mb-2 opacity-50"></i>' + msg + '</div>'; };
    var sum = function (a) { return a.reduce(function (x, y) { return x + y; }, 0); };
    if (sum(D.type.data) === 0) empty('chType', 'Aucun produit enregistré'); else
      new Chart(document.getElementById('chType'), { type: 'doughnut', data: { labels: D.type.labels, datasets: [{ data: D.type.data, backgroundColor: ['#0e7490', '#22b8cf', '#a6dbe6'], borderWidth: 3, borderColor: '#fff' }] }, options: { maintainAspectRatio: false, cutout: '64%', plugins: { legend: { position: 'bottom' } } } });
    if (sum(D.etat.data) === 0) empty('chEtat', 'Aucun produit enregistré'); else
      new Chart(document.getElementById('chEtat'), { type: 'doughnut', data: { labels: D.etat.labels, datasets: [{ data: D.etat.data, backgroundColor: ['#15803d', '#e08a0b', '#be2f45'], borderWidth: 3, borderColor: '#fff' }] }, options: { maintainAspectRatio: false, cutout: '64%', plugins: { legend: { position: 'bottom' } } } });
    if (!D.top.data.length) empty('chTop', 'Aucun produit enregistré'); else
      new Chart(document.getElementById('chTop'), { type: 'bar', data: { labels: D.top.labels.map(function (l) { return l.length > 22 ? l.slice(0, 21) + '…' : l; }), datasets: [{ data: D.top.data, backgroundColor: '#0e7490', borderRadius: 6, barThickness: 16 }] }, options: { indexAxis: 'y', maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { x: { grid: { color: '#eef2f7' }, beginAtZero: true }, y: { grid: { display: false } } } } });
  }
})();
