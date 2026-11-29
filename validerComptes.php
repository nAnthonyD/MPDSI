<?php
require_once __DIR__ . '/inc/common.php';
require_login('admin');

$usersFile = __DIR__ . '/data/users.json';
$allUsers  = load_json($usersFile);
$message   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action   = $_POST['action'] ?? '';
    $targetId = $_POST['user_id'] ?? '';

    if ($targetId === '' || !isset($allUsers[$targetId])) {
        $message = "<div class='msg-error'>Utilisateur introuvable.</div>";
    } elseif ($targetId === current_user_id()) {
        $message = "<div class='msg-error'>Vous ne pouvez pas modifier votre propre compte ici.</div>";
    } else {
        if ($action === 'validate') {
            $allUsers[$targetId]['is_validated'] = true;
            if (save_json($usersFile, $allUsers)) {
                $message = "<div class='msg-success'>Compte validé avec succès. L'utilisateur peut désormais se connecter.</div>";
            } else {
                $message = "<div class='msg-error'>Erreur lors de la sauvegarde.</div>";
            }
        } elseif ($action === 'reject') {
            unset($allUsers[$targetId]);
            if (save_json($usersFile, $allUsers)) {
                $message = "<div class='msg-success'>Demande d'inscription refusée et supprimée.</div>";
            } else {
                $message = "<div class='msg-error'>Erreur lors de la suppression.</div>";
            }
        }
    }
}

// Filtra apenas contas pendentes de validação (e não banidas)
$pendingUsers = array_filter($allUsers, function ($user) {
    $isValidated = ($user['is_validated'] ?? false) === true;
    $isBanned    = ($user['is_banned'] ?? false) === true;
    return !$isValidated && !$isBanned;
});
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Authentifier des comptes</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php require_once __DIR__ . '/inc/nav.php'; ?>

    <div class="container">
        <div class="page-header">
            <h2>Comptes en attente de validation</h2>
            <span class="badge-uses"><?= count($pendingUsers) ?> en attente</span>
        </div>

        <?= $message ?>

        <?php if (empty($pendingUsers)): ?>
            <div class="qr-preview-box">
                <p>Aucun compte en attente de validation pour le moment.</p>
            </div>
        <?php else: ?>
            <table class="table-qr">
                <thead>
                    <tr>
                        <th>Nom complet</th>
                        <th>Email</th>
                        <th>Rôle</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pendingUsers as $userId => $user): ?>
                        <?php
                            $name  = get_user_name($user, current_secret_key()) ?: 'Non renseigné';
                            $email = get_user_email($user, current_secret_key()) ?: 'Non renseigné';
                            $role  = $user['role'] ?? 'client';
                        ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?></strong></td>
                            <td><?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars(ucfirst($role), ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="cell-actions">
                                <form action="" method="POST" class="inline-form">
                                    <input type="hidden" name="action" value="validate">
                                    <input type="hidden" name="user_id" value="<?= htmlspecialchars($userId, ENT_QUOTES, 'UTF-8') ?>">
                                    <button type="submit" class="btn btn-success">Valider</button>
                                </form>

                                <form action="" method="POST" class="inline-form"
                                      onsubmit="return confirm('Refuser et supprimer cette demande de compte ?');">
                                    <input type="hidden" name="action" value="reject">
                                    <input type="hidden" name="user_id" value="<?= htmlspecialchars($userId, ENT_QUOTES, 'UTF-8') ?>">
                                    <button type="submit" class="btn btn-danger">Refuser</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</body>
</html>