/* Saisie des lignes de produits (ventes et commandes fournisseurs) — JavaScript simple, sans dépendance. */
(function () {
  var box = document.getElementById('lines');
  if (!box) return;
  var cfg = JSON.parse(box.getAttribute('data-config'));
  var vente = cfg.mode === 'vente';
  var byLabel = {}, byKey = {};
  cfg.products.forEach(function (p) { byLabel[p.label.toLowerCase()] = p; byKey[p.k] = p; });
  var fmt = function (n) { return (Math.round(n * 100) / 100).toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, ' ') + ' ' + cfg.currency; };
  var num = function (v) { var n = parseFloat(String(v).replace(',', '.')); return isNaN(n) ? 0 : n; };

  var dl = document.createElement('datalist'); dl.id = 'prodList';
  cfg.products.forEach(function (p) { var o = document.createElement('option'); o.value = p.label; o.label = 'stock : ' + p.stock + ' · ' + fmt(p.prix); dl.appendChild(o); });
  document.body.appendChild(dl);

  var head = document.createElement('div'); head.className = 'line-head';
  head.innerHTML = '<span>Produit</span><span>Qté</span><span>' + (vente ? 'Prix unitaire' : 'Prix d’achat') + '</span><span class="text-end">Total</span><span></span>';
  var list = document.createElement('div'); list.className = 'line-list';
  var add = document.createElement('button'); add.type = 'button'; add.className = 'btn btn-outline-primary btn-sm mt-2'; add.innerHTML = '<i class="bi bi-plus-lg"></i> Ajouter une ligne';
  box.appendChild(head); box.appendChild(list); box.appendChild(add);

  function row(init) {
    var r = document.createElement('div'); r.className = 'line-row';
    r.innerHTML =
      '<div class="line-prod"><input type="text" class="form-control l-text" list="prodList" placeholder="Rechercher : référence, modèle, nom…" autocomplete="off"><input type="hidden" name="l_produit[]"><div class="line-info small text-muted"></div></div>' +
      '<div><input type="number" class="form-control l-qte" name="l_qte[]" min="1" step="1" value="1" required></div>' +
      (vente ? '<div class="l-pu text-muted">—</div>' : '<div><input type="number" class="form-control l-prix" name="l_prix[]" min="0" step="0.01" value="0" required></div>') +
      '<div class="l-tot text-end fw-semibold">—</div>' +
      '<div class="text-end"><button type="button" class="btn-icon danger l-del" title="Retirer la ligne"><i class="bi bi-x-lg"></i></button></div>';
    list.appendChild(r);
    var t = r.querySelector('.l-text'), h = r.querySelector('input[type=hidden]'), q = r.querySelector('.l-qte'),
        pr = r.querySelector('.l-prix'), pu = r.querySelector('.l-pu'), tot = r.querySelector('.l-tot'), info = r.querySelector('.line-info');
    function refresh() {
      var p = byKey[h.value], qty = parseInt(q.value, 10) || 0, unit;
      q.setCustomValidity('');
      if (!p) { info.textContent = ''; tot.textContent = '—'; if (pu) pu.textContent = '—'; sums(); return; }
      info.textContent = 'Stock : ' + p.stock;
      if (vente) {
        unit = p.prix; pu.textContent = fmt(unit);
        if (qty > p.stock) { q.setCustomValidity('Stock insuffisant (' + p.stock + ' disponible(s)).'); info.innerHTML = '<span class="text-danger">Stock insuffisant : ' + p.stock + ' disponible(s)</span>'; }
      } else { unit = num(pr.value); }
      tot.textContent = fmt(qty * unit); sums();
    }
    function match() {
      var p = byLabel[t.value.trim().toLowerCase()];
      h.value = p ? p.k : ''; t.setCustomValidity(p || !t.value.trim() ? '' : 'Choisissez un produit dans la liste.');
      if (p && !vente && pr && num(pr.value) === 0) pr.value = '';   // l'utilisateur saisit le prix d'achat
      refresh();
    }
    t.addEventListener('input', match); t.addEventListener('change', match); q.addEventListener('input', refresh);
    if (pr) pr.addEventListener('input', refresh);
    r.querySelector('.l-del').addEventListener('click', function () { if (list.children.length > 1) { list.removeChild(r); sums(); } else { t.value = ''; match(); } });
    if (init && byKey[init.k]) { t.value = byKey[init.k].label; q.value = init.q; if (pr) pr.value = init.p; match(); }
    return r;
  }

  function total() {
    var s = 0;
    Array.prototype.forEach.call(list.children, function (r) {
      var p = byKey[r.querySelector('input[type=hidden]').value]; if (!p) return;
      var q = parseInt(r.querySelector('.l-qte').value, 10) || 0, pr = r.querySelector('.l-prix');
      s += q * (pr ? num(pr.value) : p.prix);
    });
    return Math.round(s * 100) / 100;
  }
  function sums() {
    var sub = total(), set = function (id, v) { var el = document.getElementById(id); if (el) el.textContent = fmt(v); };
    set('sumSub', sub);
    var rem = document.getElementById('remise'), r = rem ? Math.min(Math.max(num(rem.value), 0), sub) : 0, ttc = Math.round((sub - r) * 100) / 100;
    set('sumTotal', ttc);
    if (document.getElementById('sumHT')) { var ht = Math.round(ttc / (1 + cfg.tva / 100) * 100) / 100; set('sumHT', ht); set('sumTVA', ttc - ht); }
    var pay = document.getElementById('paiement'); if (pay) { var pv = num(pay.value); set('sumReste', Math.max(0, ttc - pv)); pay.max = ttc; }
  }
  add.addEventListener('click', function () { row().querySelector('.l-text').focus(); });
  ['remise', 'paiement'].forEach(function (id) { var el = document.getElementById(id); if (el) el.addEventListener('input', sums); });
  (cfg.rows && cfg.rows.length ? cfg.rows : [null]).forEach(function (x) { row(x); });
  window.OC_LINES_SUMS = sums;
})();
