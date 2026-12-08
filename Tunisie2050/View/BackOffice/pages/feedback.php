<?php $labels = ['suggestion' => 'Suggestion', 'bug' => 'Problème', 'autre' => 'Autre', 'astuce' => 'Astuce de plantation']; ?>
<div class="title-wrapper pt-30">
  <div class="row align-items-center">
    <div class="col-md-6"><div class="title"><h2>Suggestions</h2></div></div>
    <div class="col-md-6">
      <div class="breadcrumb-wrapper"><nav aria-label="breadcrumb"><ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= admin_url(['page' => 'dashboard']) ?>">Tableau de bord</a></li>
        <li class="breadcrumb-item active" aria-current="page">Suggestions</li>
      </ol></nav></div>
    </div>
  </div>
</div>

<div class="card-style mb-30">
  <h6 class="mb-20">Messages envoyés depuis le site (<?= count($rows) ?>)</h6>
  <div class="table-wrapper table-responsive">
    <table class="table striped-table">
      <thead>
        <tr><th><h6>Date</h6></th><th><h6>Type</h6></th><th><h6>Message</h6></th><th><h6>E-mail</h6></th><th><h6>Langue</h6></th><th><h6></h6></th></tr>
      </thead>
      <tbody>
      <?php foreach ($rows as $f): ?>
        <tr>
          <td><p><?= h($f['date']) ?></p></td>
          <td><p><?= h($labels[$f['type']] ?? $f['type']) ?></p></td>
          <td style="max-width:420px;white-space:normal"><p><?= nl2br(h($f['message'])) ?></p></td>
          <td><p><?= h($f['email'] ?: '—') ?></p></td>
          <td><p><?= h(strtoupper($f['lang'] ?? 'fr')) ?></p></td>
          <td>
            <form method="post" action="<?= admin_url(['page' => 'feedback-delete']) ?>" onsubmit="return confirm('Supprimer ce message ?')">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int)$f['idFeedback'] ?>">
              <button class="text-danger" title="Supprimer"><i class="lni lni-trash-can"></i></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="6"><p>Aucun message pour le moment.</p></td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
