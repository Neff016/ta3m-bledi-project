<?php
/** @var Models\Conversation $conversation */
/** @var Models\Message[] $messages */
/** @var int $moi */
$jeSuisVendeur = (int) $conversation->getExtra('idVendeur') === $moi;
$autre = $conversation->getExtra($jeSuisVendeur ? 'membreNom' : 'vendeurNom');
// Annonce signalée : pas de lien pour l'acheteur (page 404).
$lienAnnonce = $jeSuisVendeur || $conversation->getExtra('statutAnnonce') !== 'signalée';
?>
<a class="back" href="<?= e(url('messages')) ?>"><?= e(t('message.back')) ?></a>

<h1><?= e(t('message.with', ['name' => $autre])) ?></h1>
<p class="muted"><?= e(t('message.about')) ?>
    <?php if ($lienAnnonce): ?>
        <a href="<?= e(url('annonce', ['id' => $conversation->getIdAnnonce()])) ?>"><?= e($conversation->getExtra('titreAnnonce')) ?></a>
    <?php else: ?>
        <strong><?= e($conversation->getExtra('titreAnnonce')) ?></strong>
    <?php endif; ?>
</p>

<section class="panel">
    <?php if (!$messages): ?>
        <p class="muted"><?= e(t('message.first')) ?></p>
    <?php else: ?>
        <ul class="chat">
            <?php foreach ($messages as $m): ?>
                <li class="chat-msg<?= $m->getIdExpediteur() === $moi ? ' mine' : '' ?>">
                    <div class="chat-text"><?= nl2br(e($m->getContenu())) ?></div>
                    <small class="muted"><?= e($m->getIdExpediteur() === $moi ? t('message.you') : $autre) ?> · <?= e(datetime_fr($m->getDateEnvoi())) ?></small>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <form method="post" action="<?= e(url('message-send')) ?>" class="form" id="message-form" novalidate>
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $conversation->getIdConversation() ?>">
        <label><?= e(t('message.yours')) ?>
            <textarea name="message" rows="3" required maxlength="1000" data-label="<?= e(t('label.message')) ?>"><?= e($brouillon) ?></textarea>
        </label>
        <button class="btn" type="submit"><?= e(t('common.send')) ?></button>
    </form>
</section>
