<?php
require_once __DIR__ . '/inc/common.php';
require_login('admin');

$usersFile = __DIR__ . '/data/users.json';
$allUsers  = load_json($usersFile);
$message   = '';
$search    = trim($_GET['q'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action   = $_POST['action'] ?? '';
    $targetId = $_POST['user_id'] ?? '';

    if ($targetId === '' || !isset($allUsers[$targetId])) {
        $message = "<div class='msg-error'>Utilisateur introuvable.</div>";
    } elseif ($targetId === current_user_id()) {
        $message = "<div class='msg-error'>Vous ne pouvez pas bannir votre propre compte.</div>";
    } elseif (($allUsers[$targetId]['role'] ?? 'client') === 'admin') {
        $message = "<div class='msg-error'>Impossible de bannir un compte administrateur.</div>";
    } else {
        if ($action === 'ban') {
            $allUsers[$targetId]['is_banned'] = true;
            if (save_json($usersFile, $allUsers)) {
                $message = "<div class='msg-success'>L'utilisateur a été banni.</div>";
            } else {
                $message = "<div class='msg-error'>Erreur lors de la mise à jour.</div>";
            }
        } elseif ($action === 'unban') {
            $allUsers[$targetId]['is_banned'] = false;
            if (save_json($usersFile, $allUsers)) {
                $message = "<div class='msg-success'>Le bannissement a été levé.</div>";
            } else {
                $message = "<div class='msg-error'>Erreur lors de la mise à jour.</div>";
            }
        }
    }
}

// Filtra pelo termo de busca (nome ou email) se informado
$filteredUsers = [];
foreach ($allUsers as $userId => $user) {
    $name  = get_user_name($user, current_secret_key());
    $email = get_user_email($user, current_secret_key());

    if ($search !== '') {
        $matchName  = stripos($name, $search) !== false;
        $matchEmail = stripos($email, $search) !== false;
        if (!$matchName && !$matchEmail) {
            continue;
        }
    }

    $filteredUsers[$userId] = $user;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bannir des utilisateurs</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php require_once __DIR__ . '/inc/nav.php'; ?>

    <div class="container">
        <div class="page-header">
            <h2>Gestion des utilisateurs</h2>

            <form action="" method="GET" class="search-bar">
                <input type="text" name="q" placeholder="Rechercher par nom ou email..."
                       value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
                <button type="submit" class="btn">Rechercher</button>
                <?php if ($search !== ''): ?>
                    <a href="bannir_utilisateurs.php" class="btn btn-secondary">Réinitialiser</a>
                <?php endif; ?>
            </form>
        </div>

        <?= $message ?>

        <?php if (empty($filteredUsers)): ?>
            <div class="qr-preview-box">
                <p>Aucun utilisateur trouvé.</p>
            </div>
        <?php else: ?>
            <table class="table-qr">
                <thead>
                    <tr>
                        <th>Nom complet</th>
                        <th>Email</th>
                        <th>Rôle</th>
                        <th>Statut</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($filteredUsers as $userId => $user): ?>
                        <?php
                            $name        = get_user_name($user, current_secret_key()) ?: 'Non renseigné';
                            $email       = get_user_email($user, current_secret_key()) ?: 'Non renseigné';
                            $role        = $user['role'] ?? 'client';
                            $isBanned    = ($user['is_banned'] ?? false) === true;
                            $isValidated = ($user['is_validated'] ?? false) === true;
                            $isSelf      = ($userId === current_user_id());
                        ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?></strong>
                                <?php if ($isSelf): ?>
                                    <span class="text-muted">(Vous)</span>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars(ucfirst($role), ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <?php if ($isBanned): ?>
                                    <span class="status-badge status-banned">Banni</span>
                                <?php elseif (!$isValidated): ?>
                                    <span class="status-badge status-pending">En attente</span>
                                <?php else: ?>
                                    <span class="status-badge status-active">Actif</span>
                                <?php endif; ?>
                            </td>
                            <td class="cell-actions">
                                <?php if ($isSelf || $role === 'admin'): ?>
                                    <span class="text-muted">Protégé</span>
                                <?php elseif ($isBanned): ?>
                                    <form action="" method="POST" class="inline-form">
                                        <input type="hidden" name="action" value="unban">
                                        <input type="hidden" name="user_id" value="<?= htmlspecialchars($userId, ENT_QUOTES, 'UTF-8') ?>">
                                        <button type="submit" class="btn btn-secondary">Débannir</button>
                                    </form>
                                <?php else: ?>
                                    <form action="" method="POST" class="inline-form"
                                          onsubmit="return confirm('Confirmer le bannissement de cet utilisateur ?');">
                                        <input type="hidden" name="action" value="ban">
                                        <input type="hidden" name="user_id" value="<?= htmlspecialchars($userId, ENT_QUOTES, 'UTF-8') ?>">
                                        <button type="submit" class="btn btn-danger">Bannir</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</body>
</html>