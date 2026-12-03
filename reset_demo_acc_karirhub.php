<?php
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/access_helper.php';

if (!current_user_can('reset_demo_acc_karirhub_manage')) {
    http_response_code(403);
    echo 'Forbidden';
    exit;
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/karirhub_reset_api.php';

function karirhub_reset_h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function karirhub_reset_redirect(): void
{
    header('Location: reset_demo_acc_karirhub');
    exit;
}

function karirhub_reset_flash(string $type, string $message, ?string $requestId = null): void
{
    $_SESSION['karirhub_reset_flash'] = [
        'type' => $type,
        'message' => $message,
        'request_id' => $requestId,
    ];
}

$conn->query(
    "CREATE TABLE IF NOT EXISTS karirhub_demo_reset_credentials (
        id TINYINT UNSIGNED NOT NULL PRIMARY KEY DEFAULT 1,
        client_id VARCHAR(255) NOT NULL,
        client_secret TEXT NOT NULL,
        updated_by INT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);

if (empty($_SESSION['karirhub_reset_csrf'])) {
    $_SESSION['karirhub_reset_csrf'] = bin2hex(random_bytes(32));
}
$csrfToken = (string) $_SESSION['karirhub_reset_csrf'];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $providedToken = (string) ($_POST['csrf_token'] ?? '');
    if ($providedToken === '' || !hash_equals($csrfToken, $providedToken)) {
        http_response_code(419);
        exit('Invalid or expired request token.');
    }

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'save_credentials') {
        if (!current_user_is_super_admin()) {
            http_response_code(403);
            exit('Forbidden');
        }

        $clientId = trim((string) ($_POST['client_id'] ?? ''));
        $clientSecret = (string) ($_POST['client_secret'] ?? '');
        if ($clientId === '' || trim($clientSecret) === '') {
            karirhub_reset_flash('danger', 'Client ID dan Client Secret wajib diisi.');
            karirhub_reset_redirect();
        }
        if (strlen($clientId) > 255) {
            karirhub_reset_flash('danger', 'Client ID maksimal 255 karakter.');
            karirhub_reset_redirect();
        }

        $updatedBy = (int) ($_SESSION['user_id'] ?? 0);
        $stmt = $conn->prepare(
            'INSERT INTO karirhub_demo_reset_credentials
                (id, client_id, client_secret, updated_by)
             VALUES (1, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                client_id = VALUES(client_id),
                client_secret = VALUES(client_secret),
                updated_by = VALUES(updated_by)'
        );
        $stmt->bind_param('ssi', $clientId, $clientSecret, $updatedBy);
        $stmt->execute();
        $stmt->close();

        karirhub_reset_flash('success', 'Kredensial Karirhub berhasil disimpan.');
        karirhub_reset_redirect();
    }

    if ($action === 'reset_account') {
        $email = trim((string) ($_POST['email'] ?? ''));
        if (
            $email === ''
            || strlen($email) > 255
            || filter_var($email, FILTER_VALIDATE_EMAIL) === false
        ) {
            karirhub_reset_flash('danger', 'Masukkan alamat email yang valid (maksimal 255 karakter).');
            karirhub_reset_redirect();
        }
        if (!isset($_POST['confirm_reset'])) {
            karirhub_reset_flash('danger', 'Konfirmasi reset akun wajib dicentang.');
            karirhub_reset_redirect();
        }

        $credentialResult = $conn->query(
            'SELECT client_id, client_secret FROM karirhub_demo_reset_credentials WHERE id = 1 LIMIT 1'
        );
        $credentials = $credentialResult ? $credentialResult->fetch_assoc() : null;
        if (
            !is_array($credentials)
            || trim((string) ($credentials['client_id'] ?? '')) === ''
            || (string) ($credentials['client_secret'] ?? '') === ''
        ) {
            karirhub_reset_flash('danger', 'Kredensial API belum dikonfigurasi. Hubungi Super Admin.');
            karirhub_reset_redirect();
        }

        try {
            $apiResult = karirhub_reset_account(
                (string) $credentials['client_id'],
                (string) $credentials['client_secret'],
                $email
            );
        } catch (Throwable $e) {
            karirhub_reset_flash('danger', 'Gagal menyiapkan request reset. Periksa konfigurasi server.');
            karirhub_reset_redirect();
        }

        $requestId = (string) $apiResult['request_id'];
        $operatorMessage = karirhub_reset_result_message($apiResult, $email);
        karirhub_reset_flash($operatorMessage['type'], $operatorMessage['message'], $requestId);

        karirhub_reset_redirect();
    }

    http_response_code(400);
    exit('Unknown action.');
}

$credentials = null;
$credentialResult = $conn->query(
    'SELECT client_id, updated_by, updated_at FROM karirhub_demo_reset_credentials WHERE id = 1 LIMIT 1'
);
if ($credentialResult) {
    $credentials = $credentialResult->fetch_assoc() ?: null;
}

$flash = $_SESSION['karirhub_reset_flash'] ?? null;
unset($_SESSION['karirhub_reset_flash']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Demo Acc Karirhub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body class="bg-light">
<?php include __DIR__ . '/navbar.php'; ?>

<div class="container py-4">
    <div class="mb-4">
        <h2 class="mb-1">Reset Demo Acc Karirhub</h2>
        <div class="text-muted">Hapus data akun demo melalui Karirhub Identity Sandbox.</div>
    </div>

    <?php if (is_array($flash)): ?>
        <div class="alert alert-<?php echo karirhub_reset_h($flash['type'] ?? 'info'); ?>" role="alert">
            <div><?php echo karirhub_reset_h($flash['message'] ?? ''); ?></div>
            <?php if (!empty($flash['request_id'])): ?>
                <div class="mt-2">
                    Request ID:
                    <code class="user-select-all"><?php echo karirhub_reset_h($flash['request_id']); ?></code>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-12 col-lg-7">
            <div class="card shadow-sm">
                <div class="card-header">
                    <strong>Reset akun demo</strong>
                </div>
                <div class="card-body">
                    <?php if ($credentials === null): ?>
                        <div class="alert alert-warning">
                            Kredensial API belum dikonfigurasi. Super Admin harus menyimpannya terlebih dahulu.
                        </div>
                    <?php endif; ?>

                    <form method="post" onsubmit="return confirm('Reset seluruh data akun untuk email ini?');">
                        <input type="hidden" name="csrf_token" value="<?php echo karirhub_reset_h($csrfToken); ?>">
                        <input type="hidden" name="action" value="reset_account">

                        <div class="mb-3">
                            <label class="form-label" for="email">Email akun demo</label>
                            <input
                                class="form-control"
                                type="email"
                                id="email"
                                name="email"
                                maxlength="255"
                                value="ppandfoee@gmail.com"
                                autocomplete="off"
                                required
                            >
                            <div class="form-text">
                                API hanya memproses email yang sudah terdaftar di allowlist Karirhub.
                            </div>
                        </div>

                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="confirm_reset" name="confirm_reset" value="1" required>
                            <label class="form-check-label" for="confirm_reset">
                                Saya memahami bahwa seluruh data akun pada email ini akan dihapus.
                            </label>
                        </div>

                        <button class="btn btn-danger" type="submit" <?php echo $credentials === null ? 'disabled' : ''; ?>>
                            <i class="bi bi-arrow-counterclockwise me-1"></i>Reset Akun
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-5">
            <div class="card shadow-sm">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <strong>Kredensial API</strong>
                    <?php if ($credentials !== null): ?>
                        <span class="badge text-bg-success">Tersimpan</span>
                    <?php else: ?>
                        <span class="badge text-bg-secondary">Belum tersedia</span>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <?php if ($credentials !== null): ?>
                        <dl class="row small mb-3">
                            <dt class="col-4">Client ID</dt>
                            <dd class="col-8"><code><?php echo karirhub_reset_h($credentials['client_id']); ?></code></dd>
                            <dt class="col-4">Updated</dt>
                            <dd class="col-8 mb-0"><?php echo karirhub_reset_h($credentials['updated_at']); ?></dd>
                        </dl>
                    <?php endif; ?>

                    <?php if (current_user_is_super_admin()): ?>
                        <form method="post">
                            <input type="hidden" name="csrf_token" value="<?php echo karirhub_reset_h($csrfToken); ?>">
                            <input type="hidden" name="action" value="save_credentials">

                            <div class="mb-3">
                                <label class="form-label" for="client_id">Client ID</label>
                                <input
                                    class="form-control"
                                    type="text"
                                    id="client_id"
                                    name="client_id"
                                    maxlength="255"
                                    value="<?php echo karirhub_reset_h($credentials['client_id'] ?? ''); ?>"
                                    required
                                >
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="client_secret">Client Secret</label>
                                <input
                                    class="form-control"
                                    type="password"
                                    id="client_secret"
                                    name="client_secret"
                                    autocomplete="new-password"
                                    required
                                >
                                <div class="form-text">
                                    Secret tersimpan tidak pernah ditampilkan. Isi field ini untuk membuat atau menggantinya.
                                </div>
                            </div>
                            <button class="btn btn-primary" type="submit">
                                <i class="bi bi-key me-1"></i>Simpan Kredensial
                            </button>
                        </form>
                    <?php else: ?>
                        <div class="text-muted small">
                            Hanya Super Admin yang dapat membuat atau mengganti kredensial.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php $conn->close(); ?>
