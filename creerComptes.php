<?php
require_once __DIR__ . '/inc/common.php';

$message = "";

$file = 'data/users.json';
$allUsers = load_json($file);

$postedFullname = '';
$postedEmail    = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $postedFullname = trim($_POST['fullname'] ?? '');
    $postedEmail    = strtolower(trim($_POST['email'] ?? ''));
    $fullname       = $postedFullname;
    $email          = $postedEmail;
    $password       = $_POST['password'] ?? '';
    $confirm        = $_POST['confirm_password'] ?? '';
    $role = $_POST['role'] ?? 'client';
    $errors = [];

    // Server-side registration validation for new account creation
    if (!validate_user_name($fullname)) {
        $errors[] = "Le nom complet est invalide (2 à 50 lettres).";
    }
    if (!validate_email($email)) {
        $errors[] = "L'adresse email est invalide.";
    }
    if ($password !== $confirm) {
        $errors[] = "Les mots de passe ne correspondent pas.";
    }
    if (!validate_password($password)) {
        $errors[] = "Le mot de passe doit contenir au moins 6 caractères.";
    }

    $keyId = hash('sha256', $email);
    if (isset($allUsers[$keyId])) {
        $errors[] = "Cette adresse email est déjà utilisée.";
    }

    if (empty($errors)) {
        $allUsers[$keyId] = [
            "password_auth" => password_hash($password, PASSWORD_DEFAULT),
            "plain_email"   => $email,
            "plain_name"    => $fullname,
            "role"          => $role,
            "is_validated"  => false,
        ];

        if (save_json($file, $allUsers)) {
            $message = "
                <div class='msg-success'>
                    Compte créé avec succès, attendiez la validation de votre compte par l'administrateur.
                </div>
            ";
   //         connectIntoAccount($role, $keyId, $password, $email, $fullname);
        } else {
            $message = "<div class='msg-error'>Erreur lors de la sauvegarde des données.</div>";
        }
    } else {
        $message = "<div class='msg-error'>" . implode('<br>', $errors) . "</div>";
    }
}

$currentPage = basename($_SERVER['PHP_SELF']);
$isLoggedIn  = isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Creer un compte </title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div>
        <form action="" method="POST" id="signupForm" class="auth-form
        ">
            <h2>Creer un compte</h2>
            <div class="form-group">
                <label>Nom Complet</label>
                <input type="text" id="fullname" name="fullname" required value="<?= htmlspecialchars($postedFullname, ENT_QUOTES) ?>" 
                       pattern="^[a-zA-ZÀ-ÿ\s\-\']{2,50}$" title="2 à 50 lettres (espaces et tirets acceptés)" maxlength="50">
                <div class="field-feedback">
                    <span class="field-error" id="error-fullname"></span>
                    <span class="signup-char-counter" id="counter-fullname"></span>
                </div>
            </div>

            <div class="form-group">
                <label>Email</label>
                <input type="email" id="email" name="email" required value="<?= htmlspecialchars($postedEmail, ENT_QUOTES) ?>" 
                       maxlength="100" title="Format d'email valide requis">
                <div class="field-feedback">
                    <span class="field-error" id="error-email"></span>
                    <span class="signup-char-counter" id="counter-email"></span>
                </div>
            </div>

            <div class="lined">
                <div class="form-group">
                    <label>Mot de passe</label>
                    <input type="password" id="password" name="password" required minlength="6" maxlength="64">
                    <div class="field-feedback">
                        <span class="field-error" id="error-password"></span>
                        <span class="signup-char-counter" id="counter-password"></span>
                    </div>
                </div>

                <div class="form-group">
                    <label>Confirmer le mot de passe</label>
                    <input type="password" id="confirm_password" name="confirm_password" required minlength="6" maxlength="64">
                    <div class="field-feedback">
                        <span class="field-error" id="error-confirm_password"></span>
                        <span class="signup-char-counter" id="counter-confirm_password"></span>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label>Selectionnez un rôle</label>
                <select id="role" name="role" required>
                    <option value="client">Client</option>
                    <option value="admin">Administrateur</option>
                </select>
            </div>

            <button type="submit">S'inscrire</button>
            <?= $message ?>
            <a class="btn btn-secondary auth-switch" href="connect.php">Déjà un compte ? Se connecter</a>

        </form>
    </div>
</body>
</html>