<?php
/**
 * Carte « Appels et rappels » (livraison 37) : historique des appels d'un client, d'une intervention
 * ou d'une demande, bouton « Noter un appel » et rappels à faire. Variables attendues :
 * $jClient (int|null), $jIv (int|null), $jQuote (int|null), $jName (string), $jSms (string, SMS si pas de réponse).
 */
$jRows = journal_for($jClient ?? null, $jIv ?? null, $jQuote ?? null, 25);
$jOut = journal_outcomes();
$jColors = ['repondu' => '#34c759', 'pas_de_reponse' => '#ff3b30', 'messagerie' => '#ff9500', 'a_rappeler' => '#F07B1D', 'sms' => '#0a84ff', 'note' => '#8e8e93'];
$jAttr = 'data-j-client="'.(int)($jClient ?? 0).'" data-j-iv="'.(int)($jIv ?? 0).'" data-j-quote="'.(int)($jQuote ?? 0).'" data-j-name="'.e((string)($jName ?? '')).'" data-j-sms="'.e((string)($jSms ?? '')).'"';
?>
<div class="d-card jc" id="appels" data-j-list>
  <div class="d-card-head"><div class="d-card-title">Appels et rappels</div>
    <button type="button" class="d-btn d-btn--sm d-btn--primary" data-j-open <?= $jAttr ?>>Noter un appel</button></div>
  <div class="d-card-body">
    <?php if (!$jRows): ?><div style="font-size:.84rem;color:var(--d-t3);">Aucun appel noté. Après un appel lancé d'ici, le site demande comment il s'est passé.</div><?php endif; ?>
    <?php foreach ($jRows as $r): $pending = !empty($r['remind_at']) && empty($r['done_at']); $late = $pending && strtotime((string)$r['remind_at']) <= time(); ?>
      <div class="jc-row" data-j-row>
        <span class="jc-dot" style="background:<?= e($jColors[$r['outcome']] ?? '#8e8e93') ?>"></span>
        <div class="jc-t">
          <b><?= e($jOut[$r['outcome']] ?? 'Note') ?></b>
          <?php if ($pending): ?><span class="jc-rem<?= $late ? ' late' : '' ?>">Rappeler le <?= e(date('d/m à H\hi', strtotime((string)$r['remind_at']))) ?></span><?php elseif (!empty($r['remind_at'])): ?><span class="jc-rem ok">Rappel fait</span><?php endif; ?>
          <?php if (!empty($r['note'])): ?><div class="jc-n"><?= nl2br(e((string)$r['note'])) ?></div><?php endif; ?>
          <div class="jc-m"><?= e(date('d/m/Y H:i', strtotime((string)$r['created_at']))) ?><?= !empty($r['dispatcher_name']) ? ' · '.e((string)$r['dispatcher_name']) : '' ?></div>
        </div>
        <?php if ($pending): ?><button type="button" class="d-btn d-btn--sm" data-j-done="<?= (int)$r['id'] ?>">Fait</button><?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
</div>
<style>
.jc-row { display: flex; gap: .6rem; align-items: flex-start; padding: .55rem 0; border-top: 1px solid var(--d-border); }
.jc-row:first-child { border-top: none; padding-top: 0; }
.jc-dot { width: 9px; height: 9px; border-radius: 50%; margin-top: .4rem; flex-shrink: 0; }
.jc-t { flex: 1; min-width: 0; font-size: .86rem; } .jc-t b { font-size: .88rem; }
.jc-rem { margin-left: .4rem; font-size: .74rem; font-weight: 600; color: #c25a00; background: #fff0e3; border-radius: 99px; padding: .1rem .5rem; }
.jc-rem.late { color: #fff; background: #ff3b30; } .jc-rem.ok { color: #1e7d38; background: #e8f8ec; }
.jc-n { margin-top: .15rem; white-space: pre-line; color: var(--d-t1); } .jc-m { font-size: .74rem; color: var(--d-t3); margin-top: .15rem; }
</style>
