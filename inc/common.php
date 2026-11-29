<?php
// Shared helpers for JSON persistence, validation, encryption, session handling and role utilities
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function load_json(string $path): array {
    if (!file_exists($path)) {
        return [];
    }

    $content = file_get_contents($path);
    $decoded = json_decode($content, true);

    return is_array($decoded) ? $decoded : [];
}

function save_json(string $path, array $data): bool {
    return (bool) file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

function validate_user_name(string $name): bool {
    return $name !== '' && preg_match('/^[a-zA-ZÀ-ÿ\s\-\']{2,50}$/u', $name);
}

function validate_email(string $email): bool {
    return $email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function validate_phone(string $phone): bool {
    return $phone !== '' && preg_match('/^\+?[0-9\s\-]{8,15}$/', $phone);
}

function validate_password(string $password): bool {
    return strlen($password) >= 6;
}



function get_user_name(array $userData, ?string $secretKey = null): string {
    if (!empty($userData['plain_name'])) {
        return $userData['plain_name'];
    }
    if (!empty($userData['fullname_enc']) && $secretKey !== null) {
        return decryptData($userData['fullname_enc'], $secretKey);
    }
    return '';
}

function get_user_email(array $userData, ?string $secretKey = null): string {
    if (!empty($userData['plain_email'])) {
        return $userData['plain_email'];
    }
    if (!empty($userData['email_enc']) && $secretKey !== null) {
        return decryptData($userData['email_enc'], $secretKey);
    }
    return '';
}

function decryptData($payload, $password) {
    if (!$payload) return "";
    $decoded   = base64_decode($payload);
    $iv        = substr($decoded, 0, 16);
    $encrypted = substr($decoded, 16);
    return openssl_decrypt($encrypted, 'aes-256-cbc', $password, 0, $iv);
}

function encryptData($data, $password) {
    $iv = openssl_random_pseudo_bytes(16);
    $encrypted = openssl_encrypt($data, 'aes-256-cbc', $password, 0, $iv);
    return base64_encode($iv . $encrypted);
}

function current_user_id() {
    return $_SESSION['user_id'] ?? null;
}

function current_secret_key() {
    return $_SESSION['secret_key'] ?? null;
}

function format_price(float $p): string {
    return number_format($p, 2, ',', ' ') . ' €';
}

// --- Helpers de sessão, permissões e navegação ---

function is_logged_in(): bool {
    return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
}

function is_admin(): bool {
    return is_logged_in() && (($_SESSION['user_role'] ?? '') === 'admin');
}

function is_active_page(string $page): string {
    return basename($_SERVER['PHP_SELF']) === $page ? 'active' : '';
}

function ensure_ban(): void {
    if (!is_logged_in()) {
        return;
    }

    $allUsers = load_json(__DIR__ . '/../data/users.json');
    $userId   = current_user_id();

    if (!$userId || !isset($allUsers[$userId])) {
        session_destroy();
        header("Location: connect.php");
        exit();
    }

    if (($allUsers[$userId]['is_banned'] ?? false) === true) {
        session_destroy();
        header("Location: connect.php?banned=1");
        exit();
    }

    if (($allUsers[$userId]['is_validated'] ?? false) !== true) {
        session_destroy();
        header("Location: connect.php");
        exit();
    }
}

function require_login($role = null): void {
    if (!is_logged_in()) {
        header("Location: connect.php");
        exit();
    }

    // Garante que um usuário banido ou invalidado durante a sessão perca o acesso imediatamente
    ensure_ban();

    if ($role !== null) {
        $current = $_SESSION['user_role'] ?? '';
        if (is_array($role)) {
            if (!in_array($current, $role, true)) {
                header("Location: creerQRCode.php");
                exit();
            }
        } else {
            if ($current !== $role) {
                header("Location: creerQRCode.php");
                exit();
            }
        }
    }
}

function redirectByRole($role): void {
    switch ($role) {
        case 'admin':
            header("Location: valider_comptes.php");
            break;
        default:
            header("Location: creerQRCode.php");
            break;
    }
    exit();
}

function connectIntoAccount($userRole, $key, $password, $email = NULL, $name = NULL){
    global $allUsers;

    if ($userRole == 'admin'){
        $_SESSION['logged_in']     = true;
        $_SESSION['user_id']       = $key;
        $_SESSION['user_role']     = 'admin';
        $_SESSION['user_email']    = $email;
        $_SESSION['user_fullname'] = $name ?? $email ?? 'Admin';
        $_SESSION['secret_key']    = $password;
        redirectByRole('admin');
    }
    else{
        $_SESSION['logged_in']     = true;
        $_SESSION['user_id']       = $key;
        $_SESSION['user_role']     = $userRole;
        $_SESSION['secret_key']    = $password;

        $userRecord = $allUsers[$key] ?? [];
        $_SESSION['user_email']    = $email ?? get_user_email($userRecord, $password);
        $_SESSION['user_fullname'] = $name ?? get_user_name($userRecord, $password) ?: ($_SESSION['user_email'] ?? 'Client');

        redirectByRole($userRole);
    }
}

?>