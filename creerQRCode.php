<?php
require_once __DIR__ . '/inc/common.php';
require_login();

$qrFile    = __DIR__ . '/data/qrcodes.json';
$allQr     = load_json($qrFile);
$message   = '';
$createdQr = null;
$scanUrl   = '';

$postedName    = '';
$postedContent = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedName    = trim($_POST['name'] ?? '');
    $postedContent = trim($_POST['content'] ?? '');
    $errors        = [];

    if (mb_strlen($postedName) < 2 || mb_strlen($postedName) > 60) {
        $errors[] = "Le nom du QR Code doit contenir entre 2 et 60 caractères.";
    }
    if ($postedContent === '' || mb_strlen($postedContent) > 500) {
        $errors[] = "Le contenu (URL ou texte) est requis (500 caractères max).";
    }

    if (empty($errors)) {
        // Gera um identificador único curto
        do {
            $qrId = bin2hex(random_bytes(4));
        } while (isset($allQr[$qrId]));

        $isUrl = filter_var($postedContent, FILTER_VALIDATE_URL) !== false
                 && preg_match('#^https?://#i', $postedContent);

        $newQr = [
            'id'           => $qrId,
            'user_id'      => current_user_id(),
            'name'         => $postedName,
            'content'      => $postedContent,
            'type'         => $isUrl ? 'url' : 'text',
            'created_at'   => date('Y-m-d H:i:s'),
            'uses'         => 0,
            'last_used_at' => null,
        ];

        $allQr[$qrId] = $newQr;

        if (save_json($qrFile, $allQr)) {
            $createdQr = $newQr;

            $scheme  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $host    = $_SERVER['HTTP_HOST'] ?? 'localhost';
            $baseDir = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
            $scanUrl = "{$scheme}://{$host}{$baseDir}/scan.php?id=" . urlencode($qrId);

            $message       = "<div class='msg-success'>QR Code créé avec succès !</div>";
            $postedName    = '';
            $postedContent = '';
        } else {
            $message = "<div class='msg-error'>Erreur lors de l'enregistrement du QR Code.</div>";
        }
    } else {
        $message = "<div class='msg-error'>" . implode('<br>', $errors) . "</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Créer un QR Code</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
</head>
<body>
    <?php require_once __DIR__ . '/inc/nav.php'; ?>

    <div class="container">
        <?= $message ?>

        <form action="" method="POST" id="createQrForm">
            <h2>Créer un QR Code</h2>

            <div class="form-group">
                <label for="name">Nom du QR Code</label>
                <input type="text" id="name" name="name" required maxlength="60"
                       placeholder="Ex : Menu du restaurant, Site vitrine..."
                       value="<?= htmlspecialchars($postedName, ENT_QUOTES, 'UTF-8') ?>">
            </div>

            <div class="form-group">
                <label for="content">URL de destination ou texte</label>
                <input type="text" id="content" name="content" required maxlength="500"
                       placeholder="https://exemple.com"
                       value="<?= htmlspecialchars($postedContent, ENT_QUOTES, 'UTF-8') ?>">
            </div>

            <button type="submit">Générer le QR Code</button>
        </form>

        <?php if ($createdQr !== null): ?>
            <div class="qr-preview-box">
                <h3><?= htmlspecialchars($createdQr['name'], ENT_QUOTES, 'UTF-8') ?></h3>
                <div id="qrcode-output"></div>
                <p class="qr-meta">
                    <strong>Destination :</strong> <?= htmlspecialchars($createdQr['content'], ENT_QUOTES, 'UTF-8') ?><br>
                    <strong>Lien de suivi :</strong> <code><?= htmlspecialchars($scanUrl, ENT_QUOTES, 'UTF-8') ?></code>
                </p>
                <button type="button" id="download-qr" class="btn">Télécharger en PNG</button>
            </div>

            <script>
                const scanUrl = <?= json_encode($scanUrl) ?>;
                const qrName  = <?= json_encode($createdQr['name']) ?>;

                new QRCode(document.getElementById("qrcode-output"), {
                    text: scanUrl,
                    width: 220,
                    height: 220,
                    colorDark: "#000000",
                    colorLight: "#ffffff",
                    correctLevel: QRCode.CorrectLevel.H
                });

                document.getElementById("download-qr").addEventListener("click", function () {
                    const canvas = document.querySelector("#qrcode-output canvas");
                    const img    = document.querySelector("#qrcode-output img");
                    const dataUrl = canvas ? canvas.toDataURL("image/png") : (img ? img.src : null);

                    if (!dataUrl) return;

                    const link = document.createElement("a");
                    link.href = dataUrl;
                    link.download = qrName.toLowerCase().replace(/[^a-z0-9]+/g, "_") + ".png";
                    link.click();
                });
            </script>
        <?php endif; ?>
    </div>
</body>
</html>