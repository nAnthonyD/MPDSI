<?php
require_once __DIR__ . '/inc/common.php';
require_login();

$qrFile  = __DIR__ . '/data/qrcodes.json';
$allQr   = load_json($qrFile);
$userId  = current_user_id();
$message = '';

// Exclusão de QR Code
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $targetId = $_POST['qr_id'] ?? '';

    if (isset($allQr[$targetId])) {
        $isOwner = ($allQr[$targetId]['user_id'] ?? '') === $userId;

        if ($isOwner || is_admin()) {
            unset($allQr[$targetId]);
            if (save_json($qrFile, $allQr)) {
                $message = "<div class='msg-success'>QR Code supprimé.</div>";
            } else {
                $message = "<div class='msg-error'>Erreur lors de la suppression.</div>";
            }
        } else {
            $message = "<div class='msg-error'>Action non autorisée.</div>";
        }
    }
}

// Filtra os QR Codes do usuário atual (admins podem ver todos se passarem ?all=1)
$showAll = is_admin() && (($_GET['all'] ?? '') === '1');
$userQrs = array_filter($allQr, function ($qr) use ($userId, $showAll) {
    return $showAll || (($qr['user_id'] ?? '') === $userId);
});

// Ordena do mais recente para o mais antigo
uasort($userQrs, function ($a, $b) {
    return strcmp($b['created_at'] ?? '', $a['created_at'] ?? '');
});

$scheme  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host    = $_SERVER['HTTP_HOST'] ?? 'localhost';
$baseDir = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
$baseScanUrl = "{$scheme}://{$host}{$baseDir}/scan.php?id=";
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes QR Codes</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
</head>
<body>
    <?php require_once __DIR__ . '/inc/nav.php'; ?>

    <div class="container">
        <div class="page-header">
            <h2><?= $showAll ? 'Tous les QR Codes' : 'Mes QR Codes' ?></h2>
            <div>
                <?php if (is_admin()): ?>
                    <?php if ($showAll): ?>
                        <a href="historiqueQRCodes.php" class="btn btn-secondary">Voir uniquement les miens</a>
                    <?php else: ?>
                        <a href="historiqueQRCodes.php?all=1" class="btn btn-secondary">Voir tous les utilisateurs</a>
                    <?php endif; ?>
                <?php endif; ?>
                <a href="creer_qr.php" class="btn">+ Nouveau QR Code</a>
            </div>
        </div>

        <?= $message ?>

        <?php if (empty($userQrs)): ?>
            <p class="empty-state">Aucun QR Code trouvé. <a href="creer_qr.php">Créer votre premier QR Code</a>.</p>
        <?php else: ?>
            <table class="table-qr">
                <thead>
                    <tr>
                        <th>Nom</th>
                        <th>Destination</th>
                        <th>Date de création</th>
                        <th>Utilisations</th>
                        <th>Dernier scan</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($userQrs as $qr): ?>
                        <?php
                            $id        = $qr['id'];
                            $scanLink  = $baseScanUrl . urlencode($id);
                            $createdAt = !empty($qr['created_at']) ? date('d/m/Y H:i', strtotime($qr['created_at'])) : '-';
                            $lastUsed  = !empty($qr['last_used_at']) ? date('d/m/Y H:i', strtotime($qr['last_used_at'])) : 'Jamais';
                            $uses      = (int) ($qr['uses'] ?? 0);
                        ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($qr['name'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                            <td class="cell-content" title="<?= htmlspecialchars($qr['content'], ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars($qr['content'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td><?= $createdAt ?></td>
                            <td><span class="badge-uses"><?= $uses ?></span></td>
                            <td><?= $lastUsed ?></td>
                            <td class="cell-actions">
                                <button type="button"
                                        class="btn btn-secondary btn-view-qr"
                                        data-name="<?= htmlspecialchars($qr['name'], ENT_QUOTES, 'UTF-8') ?>"
                                        data-url="<?= htmlspecialchars($scanLink, ENT_QUOTES, 'UTF-8') ?>">
                                    Voir QR
                                </button>

                                <form action="" method="POST" class="inline-form"
                                      onsubmit="return confirm('Supprimer ce QR Code ?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="qr_id" value="<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>">
                                    <button type="submit" class="btn btn-danger">Supprimer</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <!-- Modal para visualizar e baixar o QR Code -->
    <div id="qrModal" class="modal-overlay" style="display: none;">
        <div class="modal-box">
            <h3 id="modalQrTitle"></h3>
            <div id="modalQrContainer"></div>
            <div class="modal-actions">
                <button type="button" id="modalDownloadBtn" class="btn">Télécharger PNG</button>
                <button type="button" id="modalCloseBtn" class="btn btn-secondary">Fermer</button>
            </div>
        </div>
    </div>

    <script>
        const modal          = document.getElementById("qrModal");
        const modalTitle     = document.getElementById("modalQrTitle");
        const modalContainer = document.getElementById("modalQrContainer");
        let currentQrName    = "qrcode";

        document.querySelectorAll(".btn-view-qr").forEach(btn => {
            btn.addEventListener("click", () => {
                currentQrName = btn.dataset.name;
                modalTitle.textContent = currentQrName;
                modalContainer.innerHTML = "";

                new QRCode(modalContainer, {
                    text: btn.dataset.url,
                    width: 220,
                    height: 220,
                    colorDark: "#000000",
                    colorLight: "#ffffff",
                    correctLevel: QRCode.CorrectLevel.H
                });

                modal.style.display = "flex";
            });
        });

        document.getElementById("modalCloseBtn").addEventListener("click", () => {
            modal.style.display = "none";
        });

        modal.addEventListener("click", (e) => {
            if (e.target === modal) modal.style.display = "none";
        });

        document.getElementById("modalDownloadBtn").addEventListener("click", () => {
            const canvas  = modalContainer.querySelector("canvas");
            const img     = modalContainer.querySelector("img");
            const dataUrl = canvas ? canvas.toDataURL("image/png") : (img ? img.src : null);
            if (!dataUrl) return;

            const link = document.createElement("a");
            link.href = dataUrl;
            link.download = currentQrName.toLowerCase().replace(/[^a-z0-9]+/g, "_") + ".png";
            link.click();
        });
    </script>
</body>
</html>