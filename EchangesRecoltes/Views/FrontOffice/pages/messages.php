<div class="notif-head">
    <h1><?= e(t('message.title')) ?></h1>
</div>

<?php if (!$result['items']): ?>
    <p class="empty"><?= e(t('message.no_conversation')) ?></p>
<?php else: ?>
    <ul class="notif-list">
        <?php foreach ($result['items'] as $c): ?>
            <?php
            $nonLus  = (int) $c->getExtra('nonLus', 0);
            $autre   = $c->getIdMembre() === $moi ? $c->getExtra('vendeurNom') : $c->getExtra('membreNom');
            $extrait = (string) $c->getExtra('dernierMessage', '');
            $extrait = mb_strlen($extrait) > 80 ? mb_substr($extrait, 0, 80) . '…' : $extrait;
            ?>
            <li class="notif<?= $nonLus > 0 ? ' unread' : '' ?>">
                <a class="notif-open" href="<?= e(url('conversation', ['id' => $c->getIdConversation()])) ?>">
                    <span class="conv-info">
                        <span class="notif-text"><?= e($autre) ?> — <?= e($c->getExtra('titreAnnonce')) ?></span>
                        <span class="conv-extrait muted"><?= e($extrait !== '' ? $extrait : t('message.none')) ?></span>
                    </span>
                    <span class="notif-date">
                        <?= e(datetime_fr($c->getDateDernierMessage())) ?>
                        <?php if ($nonLus > 0): ?>
                            <span class="badge badge-danger"><?= e(tn('count.unread', $nonLus)) ?></span>
                        <?php endif; ?>
                    </span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>

    <?php if ($result['pages'] > 1): ?>
        <nav class="pagination">
            <?php for ($i = 1; $i <= $result['pages']; $i++): ?>
                <a class="<?= $i === $result['page'] ? 'active' : '' ?>" href="<?= e(url('messages', ['p' => $i])) ?>"><?= $i ?></a>
            <?php endfor; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>
