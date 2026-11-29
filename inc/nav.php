<?php
require_once __DIR__ . '/common.php';
?>

<nav class="navbar">
    <div class="nav-brand">
        <a href="<?= is_logged_in() ? 'creerQRCode.php' : 'connect.php' ?>">
             <img class="nav-logo" src="https://www.cyje.fr/wp-content/uploads/2025/06/logo-1.webp" 
             alt="Cy Junior Engineering" decoding="async" sizes="(max-width: 547px) 100vw, 547px"></a>
    </div>

        <ul class="nav-links">
        <?php if (is_logged_in()): ?>
                <li>
                    <a href="creerQRCode.php" class="<?= is_active_page('creerQRCode.php') ?>">
                    Créer un QR Code
                </a>
            </li>
            <li>
                <a href="historiqueQRCodes.php" class="<?= is_active_page('historiqueQRCodes.php') ?>">
                    Mes QR Codes
                </a>
            </li>

            <?php if (is_admin()): ?>
                <li class="nav-divider"></li>
                <li>
                    <a href="valider_comptes.php" class="<?= is_active_page('valider_comptes.php') ?>">
                        Authentifier des comptes
                    </a>
                </li>
                <li>
                    <a href="bannir_utilisateurs.php" class="<?= is_active_page('bannir_utilisateurs.php') ?>">
                        Bannir des utilisateurs
                    </a>
                </li>
            <?php endif; ?>
        <?php else: ?>
            <li>
                <a href="connect.php" class="<?= is_active_page('connect.php') ?>">
                    Se connecter
                </a>
            </li>
            <li>
                <a href="inscription.php" class="<?= is_active_page('inscription.php') ?>">
                    Créer un compte
                </a>
            </li>
        <?php endif; ?>
    </ul>

    <?php if (is_logged_in()): ?>
        <div class="nav-user">
            <span class="user-info">
                <?= htmlspecialchars($_SESSION['user_fullname'] ?? 'Utilisateur', ENT_QUOTES, 'UTF-8') ?>
                <?php if (is_admin()): ?>
                    <span class="badge-admin">Admin</span>
                <?php endif; ?>
            </span>
            <a href="logout.php" class="btn-logout">Déconnexion</a>
        </div>
    <?php endif; ?>
</nav>