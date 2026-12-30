<?php
declare(strict_types=1);
/**
 * Bloc « Faire payer par carte » de l'application technicien : montant (repris du rapport),
 * QR code à faire scanner au client (ou lien envoyé par SMS), état « Payé » en direct.
 * Affiché seulement si le paiement en ligne est activé (admin → Paiements). Voir tech/paiement.php.
 */

/** Montant proposé : montant saisi, sinon chiffrage du rapport (TTC). */
function tech_pay_amount(array $iv): float
{
    if (isset($iv['amount_ttc']) && $iv['amount_ttc'] !== null && (float)$iv['amount_ttc'] > 0) return (float)$iv['amount_ttc'];
    try { return (float)(tech_report_pricing($iv)['total_ttc'] ?? 0); } catch (Throwable $e) { return 0.0; }
}

function tech_pay_card(array $iv, string $endpoint, string $csrf): string
{
    if (!function_exists('payments_enabled') || !payments_enabled()) return '';
    $amount = tech_pay_amount($iv);
    $phone = preg_replace('/[^\d+]/', '', (string)($iv['client_phone'] ?? $iv['phone'] ?? ''));
    return '<div class="tpay" id="tpay" data-id="'.(int)$iv['id'].'" data-url="'.e($endpoint).'" data-csrf="'.e($csrf).'" data-phone="'.e($phone).'" data-qr="'.e(url_for('assets/js/qrcode.js')).'">'
        .'<div class="tpay-h">💳 Faire payer par carte</div>'
        .'<div class="tpay-row"><input class="ta-input" id="tpay-amt" inputmode="decimal" value="'.($amount > 0 ? e(number_format($amount, 2, ',', '')) : '').'" placeholder="Montant TTC"><button type="button" class="ta-btn primary" id="tpay-go">Afficher le QR code</button></div>'
        .'<div class="tpay-res" id="tpay-res" hidden></div></div>'
        .<<<'HTML'
<style>
.tpay{border:1px solid #c7d2fe;background:#eef2ff;border-radius:12px;padding:.7rem .8rem;margin:.7rem 0}
.tpay-h{font-weight:700;margin-bottom:.45rem;color:#312e81}
.tpay-row{display:flex;gap:.5rem}.tpay-row .ta-input{flex:1;min-width:0}
.tpay-res{text-align:center;margin-top:.6rem;font-size:.88rem;color:#1e1b4b}
.tpay-qr{background:#fff;display:inline-block;padding:10px;border-radius:12px;margin:.4rem 0}.tpay-qr img,.tpay-qr svg{display:block;width:220px;height:220px}
.tpay-links{display:flex;gap:.8rem;justify-content:center;flex-wrap:wrap;margin-top:.3rem}.tpay-links a,.tpay-links button{font-size:.85rem;color:#3730a3;background:none;border:0;text-decoration:underline;padding:0}
.tpay-paid{font-size:1.1rem;font-weight:800;color:#15803d;padding:.6rem 0}
</style>
<script>
(function () {
  var box = document.getElementById('tpay'); if (!box) return;
  var res = document.getElementById('tpay-res'), timer = null;
  function post(data) {
    var fd = new FormData(); fd.append('id', box.dataset.id); fd.append('csrf_token', box.dataset.csrf);
    for (var k in data) fd.append(k, data[k]);
    return fetch(box.dataset.url, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); });
  }
  function loadQr(cb) { if (window.qrcode) return cb(); var s = document.createElement('script'); s.src = box.dataset.qr; s.onload = cb; s.onerror = cb; document.head.appendChild(s); }
  function paid(j) {
    clearInterval(timer);
    res.hidden = false; res.innerHTML = '<div class="tpay-paid">✅ Payé ' + j.amount + (j.paid_at ? ' à ' + j.paid_at : '') + '</div>';
    // Rapport : « Le client a-t-il payé ? » → Oui, par carte, montant.
    var yes = document.querySelector('#pay-seg button[data-v="payé"]'); if (yes && !yes.classList.contains('on-yes')) yes.click();
    var m = document.querySelector('select[name="payment_method"]'); if (m) m.value = 'Carte bancaire';
    var a = document.querySelector('input[name="amount_ttc"]'); if (a && !a.value) a.value = j.amount.replace(/[^\d,]/g, '');
  }
  function show(j) {
    if (j.status === 'paye') return paid(j);
    loadQr(function () {
      var qr = '';
      if (window.qrcode) { var q = qrcode(0, 'M'); q.addData(j.url); q.make(); qr = q.createSvgTag({ cellSize: 6, margin: 0, scalable: true }); }
      var sms = box.dataset.phone ? '<a href="sms:' + box.dataset.phone + '?&body=' + encodeURIComponent('Lien de paiement (' + j.amount + ') : ' + j.url) + '">Envoyer par SMS</a>' : '';
      res.hidden = false;
      res.innerHTML = '<b>' + j.amount + '</b> — faites scanner ce code au client' + (qr ? '<br><span class="tpay-qr">' + qr + '</span>' : '<br>')
        + '<div class="tpay-links">' + sms + '<button type="button" id="tpay-copy">Copier le lien</button></div><div style="margin-top:.4rem;color:#4338ca">En attente du paiement…</div>';
      var c = document.getElementById('tpay-copy');
      c.onclick = function () { (navigator.clipboard ? navigator.clipboard.writeText(j.url) : Promise.reject()).then(function () { c.textContent = 'Lien copié'; }, function () { prompt('Lien de paiement', j.url); }); };
      clearInterval(timer);
      timer = setInterval(function () { post({ action: 'status' }).then(function (k) { if (k.status === 'paye') paid(k); }).catch(function () {}); }, 4000);
    });
  }
  document.getElementById('tpay-go').addEventListener('click', function () {
    var b = this; b.disabled = true;
    post({ action: 'create', amount: document.getElementById('tpay-amt').value }).then(function (j) {
      b.disabled = false; if (!j.ok) { res.hidden = false; res.textContent = j.error || 'Erreur'; return; } show(j);
    }).catch(function () { b.disabled = false; res.hidden = false; res.textContent = 'Pas de réseau : réessayez.'; });
  });
  post({ action: 'status' }).then(function (j) { if (j.status === 'paye') paid(j); }).catch(function () {});
})();
</script>
HTML;
}
