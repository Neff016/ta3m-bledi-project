<div class="notif-head">
    <h1><?= e(t('notif.title')) ?></h1>
    <?php if ($nonLues > 0): ?>
        <form method="post" action="<?= e(url('notifications-read')) ?>">
            <?= csrf_field() ?>
            <button class="btn btn-light btn-sm" type="submit"><?= e(t('notif.mark_all', ['n' => $nonLues])) ?></button>
        </form>
    <?php endif; ?>
</div>

<?php if (!$result['items']): ?>
    <p class="empty"><?= e(t('notif.none')) ?></p>
<?php else: ?>
    <ul class="notif-list">
        <?php foreach ($result['items'] as $n): ?>
            <li class="notif<?= $n->isLue() ? '' : ' unread' ?>">
                <?php /* POST + CSRF : marque la notification comme lue, puis redirige. */ ?>
                <form method="post" action="<?= e(url('notification-open')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $n->getIdNotification() ?>">
                    <button class="notif-open" type="submit">
                        <span class="notif-text"><?= $n->isLue() ? '' : '● ' ?><?= e(notif_text($n)) ?></span>
                        <span class="notif-date"><?= e(datetime_fr($n->getDateNotification())) ?></span>
                    </button>
                </form>
            </li>
        <?php endforeach; ?>
    </ul>

    <?php if ($result['pages'] > 1): ?>
        <nav class="pagination">
            <?php for ($i = 1; $i <= $result['pages']; $i++): ?>
                <a class="<?= $i === $result['page'] ? 'active' : '' ?>" href="<?= e(url('notifications', ['p' => $i])) ?>"><?= $i ?></a>
            <?php endfor; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>
