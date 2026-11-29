<?php
require_once __DIR__ . '/inc/common.php';

// Se já estiver autenticado, redireciona conforme o papel
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    //redirectByRole($_SESSION['user_role'] ?? 'client');
}

$message  = "";
$file     = 'data/users.json';
$allUsers = load_json($file);

$postedEmail = '';

// Mensagem vinda do redirecionamento de ensure_ban()
if (isset($_GET['banned']) && $_GET['banned'] === '1') {
    $message = "<div class='msg-error'>Votre compte a été suspendu.</div>";
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $postedEmail = strtolower(trim($_POST['email'] ?? ''));
    $password    = $_POST['password'] ?? '';
    $errors      = [];

    if (!validate_email($postedEmail)) {
        $errors[] = "L'adresse email est invalide.";
    }
    if ($password === '') {
        $errors[] = "Le mot de passe est requis.";
    }

    if (empty($errors)) {
        $keyId = hash('sha256', $postedEmail);
        $user  = $allUsers[$keyId] ?? null;

        if (!$user || !isset($user['password_auth']) || !password_verify($password, $user['password_auth'])) {
            $errors[] = "Email ou mot de passe incorrect.";
        } elseif (($user['is_banned'] ?? false) === true) {
            $errors[] = "Votre compte a été suspendu.";
        } elseif (($user['is_validated'] ?? false) !== true) {
            $errors[] = "Votre compte n'a pas encore été validé.";
        } else {
            $role     = $user['role'] ?? 'client';
            $email    = get_user_email($user, $password) ?: null;
            $fullname = get_user_name($user, $password) ?: null;

            connectIntoAccount($role, $keyId, $password, $email, $fullname);
        }
    }

    if (!empty($errors)) {
        $message = "<div class='msg-error'>" . implode('<br>', $errors) . "</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Se connecter</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div>

        <form action="" method="POST" id="loginForm" class="auth-form">
            <h2>Se connecter</h2>

            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required
                       value="<?= htmlspecialchars($postedEmail, ENT_QUOTES) ?>"
                       maxlength="100" title="Format d'email valide requis">
                <div class="field-feedback">
                    <span class="field-error" id="error-email"></span>
                </div>
            </div>

            <div class="form-group">
                <label for="password">Mot de passe</label>
                <input type="password" id="password" name="password" required minlength="6" maxlength="64">
                <div class="field-feedback">
                    <span class="field-error" id="error-password"></span>
                </div>
            </div>

            <button type="submit">Se connecter</button>
            <?= $message ?>
            <a class="btn btn-secondary auth-switch" href="creerComptes.php">Créer un compte</a>

        </form>
    </div>
</body>
</html>