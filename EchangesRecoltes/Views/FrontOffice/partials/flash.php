<?php foreach ($flashes as $m): ?>
    <div class="alert alert-<?= e($m['type']) ?>"><?= e($m['message']) ?></div>
<?php endforeach; ?>
