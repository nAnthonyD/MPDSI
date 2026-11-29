<?php
require_once __DIR__ . '/inc/common.php';

$qrId   = trim($_GET['id'] ?? '');
$qrFile = __DIR__ . '/data/qrcodes.json';
$allQr  = load_json($qrFile);

if ($qrId === '' || !isset($allQr[$qrId])) {
    http_response_code(404);
    echo "QR Code introuvable.";
    exit();
}

// Atualiza estatísticas de uso
$allQr[$qrId]['uses']         = ((int) ($allQr[$qrId]['uses'] ?? 0)) + 1;
$allQr[$qrId]['last_used_at'] = date('Y-m-d H:i:s');
save_json($qrFile, $allQr);

$content = $allQr[$qrId]['content'] ?? '';

// Se o conteúdo for uma URL http/https, redireciona automaticamente
if (preg_match('#^https?://#i', $content)) {
    header("Location: " . $content);
    exit();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($allQr[$qrId]['name'] ?? 'QR Code', ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <div class="qr-preview-box">
            <h2><?= htmlspecialchars($allQr[$qrId]['name'] ?? 'Contenu du QR Code', ENT_QUOTES, 'UTF-8') ?></h2>
            <p><?= nl2br(htmlspecialchars($content, ENT_QUOTES, 'UTF-8')) ?></p>
        </div>
    </div>
</body>
</html>