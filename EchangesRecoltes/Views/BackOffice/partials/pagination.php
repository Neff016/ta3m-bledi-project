<?php
/**
 * Pagination d'une liste : première, dernière et pages voisines (1 … 4 5 6 … 20).
 * @var array{pages: int, page: int} $result  @var array<string, string> $query  @var string $currentPage
 */
if ($result['pages'] > 1): $avant = 0; ?>
    <nav class="pagination" aria-label="<?= e(t('admin.pages')) ?>">
        <?php for ($i = 1; $i <= $result['pages']; $i++): ?>
            <?php if ($i !== 1 && $i !== $result['pages'] && abs($i - $result['page']) > 2) { continue; } ?>
            <?php if ($i - $avant > 1): ?><span class="muted">…</span><?php endif; $avant = $i; ?>
            <a <?= $i === $result['page'] ? 'class="active" aria-current="page" ' : '' ?>href="<?= e(url($currentPage, $query + ['p' => $i])) ?>"><?= $i ?></a>
        <?php endfor; ?>
    </nav>
<?php endif; ?>
