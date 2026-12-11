<?php
/*
 * Back Office : messages envoyés depuis la page Contact du site (table message_contact)
 * Actions (POST + jeton CSRF) : marquer comme traité / supprimer.
 */
require_once __DIR__ . '/../../Controller/AuthGuard.php';
require_once __DIR__ . '/../../Config/config.php';

requireAdmin();
$pdo = config::getConnexion();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {          // le jeton CSRF est vérifié par AuthGuard
    $id = (int) ($_POST['id'] ?? 0);
    if ($id > 0 && ($_POST['action'] ?? '') === 'traiter') {
        $pdo->prepare('UPDATE message_contact SET traite = 1 - traite WHERE id = ?')->execute([$id]);
        setFlash('Statut du message mis à jour.');
    } elseif ($id > 0 && ($_POST['action'] ?? '') === 'supprimer') {
        $pdo->prepare('DELETE FROM message_contact WHERE id = ?')->execute([$id]);
        setFlash('Message supprimé.');
    }
    header('Location: messagesContact.php' . (isset($_GET['filtre']) ? '?filtre=' . urlencode($_GET['filtre']) : ''));
    exit;
}

$filtre = in_array($_GET['filtre'] ?? '', ['nouveaux', 'traites'], true) ? $_GET['filtre'] : 'tous';
$messages = [];
$tableAbsente = false;
try {
    $sql = 'SELECT * FROM message_contact'
         . ($filtre === 'nouveaux' ? ' WHERE traite = 0' : ($filtre === 'traites' ? ' WHERE traite = 1' : ''))
         . ' ORDER BY dateEnvoi DESC';
    $messages = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    $nbNouveaux = (int) $pdo->query('SELECT COUNT(*) FROM message_contact WHERE traite = 0')->fetchColumn();
} catch (PDOException $e) {
    $tableAbsente = true;
    $nbNouveaux = 0;
}
$flash = getFlash();

$titrePage = 'Messages de contact';
$boActif   = 'messagesContact.php';
require __DIR__ . '/partials/boHaut.php';
?>
                    <div class="d-sm-flex align-items-center justify-content-between mb-4">
                        <h1 class="h3 mb-0 text-gray-800">Messages de contact</h1>
                        <div class="btn-group">
                            <a href="messagesContact.php" class="btn btn-sm <?= $filtre === 'tous' ? 'btn-primary' : 'btn-outline-primary' ?>">Tous</a>
                            <a href="messagesContact.php?filtre=nouveaux" class="btn btn-sm <?= $filtre === 'nouveaux' ? 'btn-primary' : 'btn-outline-primary' ?>">Nouveaux (<?= $nbNouveaux ?>)</a>
                            <a href="messagesContact.php?filtre=traites" class="btn btn-sm <?= $filtre === 'traites' ? 'btn-primary' : 'btn-outline-primary' ?>">Traités</a>
                        </div>
                    </div>

                    <?php if ($flash): ?>
                        <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
                    <?php endif; ?>

                    <?php if ($tableAbsente): ?>
                        <div class="alert alert-warning">La table des messages n'existe pas encore : importez <code>SQL/ta3m_bledi_notifications.sql</code> dans phpMyAdmin.</div>
                    <?php elseif (!$messages): ?>
                        <div class="card shadow mb-4"><div class="card-body text-gray-600">Aucun message.</div></div>
                    <?php endif; ?>

                    <?php foreach ($messages as $m): ?>
                        <div class="card shadow mb-3 <?= $m['traite'] ? '' : 'border-left-primary' ?>">
                            <div class="card-header py-3 d-flex flex-wrap justify-content-between align-items-center">
                                <div>
                                    <strong class="text-primary"><?= e($m['sujet']) ?></strong>
                                    <?php if (!$m['traite']): ?><span class="badge badge-primary ml-2">Nouveau</span><?php endif; ?>
                                    <div class="small text-gray-600"><?= e($m['nom']) ?> · <a href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a> · <?= e(date('d/m/Y à H:i', strtotime($m['dateEnvoi']))) ?></div>
                                </div>
                                <div class="d-flex">
                                    <a class="btn btn-sm btn-outline-success mr-2" href="mailto:<?= e($m['email']) ?>?subject=<?= rawurlencode('Re : ' . $m['sujet']) ?>"><i class="fas fa-reply"></i> Répondre</a>
                                    <form method="post" class="mr-2"><?= champCsrf() ?><input type="hidden" name="id" value="<?= (int) $m['id'] ?>"><input type="hidden" name="action" value="traiter">
                                        <button class="btn btn-sm btn-outline-primary"><i class="fas fa-check"></i> <?= $m['traite'] ? 'Marquer non traité' : 'Marquer traité' ?></button></form>
                                    <form method="post" onsubmit="return confirm('Supprimer ce message ?');"><?= champCsrf() ?><input type="hidden" name="id" value="<?= (int) $m['id'] ?>"><input type="hidden" name="action" value="supprimer">
                                        <button class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button></form>
                                </div>
                            </div>
                            <div class="card-body" style="white-space:pre-line"><?= e($m['message']) ?></div>
                        </div>
                    <?php endforeach; ?>
<?php require __DIR__ . '/partials/boBas.php'; ?>
