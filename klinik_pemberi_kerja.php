<?php
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);
mysqli_report(MYSQLI_REPORT_OFF);

require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/access_helper.php';

if (!(current_user_can('klinik_pemberi_kerja_manage') || current_user_can('manage_settings'))) {
    http_response_code(403);
    exit('Forbidden');
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
if (empty($_SESSION['kpk_admin_csrf'])) {
    $_SESSION['kpk_admin_csrf'] = bin2hex(random_bytes(32));
}

function kpk_h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function kpk_table_exists(mysqli $conn, string $table): bool
{
    $table = $conn->real_escape_string($table);
    $result = $conn->query("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '$table' LIMIT 1");
    return $result && $result->num_rows > 0;
}

function kpk_query(mysqli $conn, string $sql, string $types = '', array $params = []): array
{
    $rows = [];
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        return $rows;
    }
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    if ($stmt->execute()) {
        $result = $stmt->get_result();
        while ($result && ($row = $result->fetch_assoc())) {
            $rows[] = $row;
        }
    }
    $stmt->close();
    return $rows;
}

$sectors = [
    'A' => 'Pertanian, Kehutanan, dan Perikanan',
    'B' => 'Pertambangan dan Penggalian',
    'C' => 'Industri',
    'D' => 'Penyediaan Listrik, Gas, Uap/Air Panas, dan Udara Dingin',
    'E' => 'Penyediaan Air, Pengelolaan Air Limbah, Penanganan Limbah, dan Remediasi',
    'F' => 'Konstruksi',
    'G' => 'Perdagangan Besar dan Eceran',
    'H' => 'Transportasi dan Penyimpanan',
    'I' => 'Aktivitas Penyediaan Akomodasi dan Makan Minum',
    'J' => 'Aktivitas Penerbitan, Penyiaran, serta Produksi dan Distribusi Konten',
    'K' => 'Aktivitas Telekomunikasi, Pemrograman Komputer, Konsultansi, Infrastruktur Komputasi, dan Jasa Informasi Lainnya',
    'L' => 'Aktivitas Keuangan dan Asuransi',
    'M' => 'Aktivitas Real Estat',
    'N' => 'Aktivitas Profesional, Ilmiah, dan Teknis',
    'O' => 'Aktivitas Administratif dan Penunjang Usaha',
    'P' => 'Administrasi Pemerintahan dan Pertahanan, serta Jaminan Sosial Wajib',
    'Q' => 'Pendidikan',
    'R' => 'Aktivitas Kesehatan Manusia dan Aktivitas Sosial',
    'S' => 'Kesenian, Olahraga, dan Rekreasi',
    'T' => 'Aktivitas Jasa Lainnya',
    'U' => 'Aktivitas Rumah Tangga sebagai Pemberi Kerja dan Aktivitas Produksi Barang dan Jasa oleh Rumah Tangga untuk Keperluan Sendiri yang Tidak Terdiferensiasi',
    'V' => 'Aktivitas Badan Internasional dan Badan Ekstra Internasional Lainnya',
];

$conn = null;
$activeDb = '';
foreach (['paskerid_db_prod', 'job_admin_prod'] as $dbName) {
    $candidate = @new mysqli('localhost', 'root', '', $dbName);
    if (!$candidate->connect_error && kpk_table_exists($candidate, 'klinik_pemberi_kerja_submissions')) {
        $conn = $candidate;
        $activeDb = $dbName;
        $conn->set_charset('utf8mb4');
        break;
    }
    $candidate->close();
}
$hasTable = $conn instanceof mysqli;

$search = trim((string) ($_GET['q'] ?? ''));
$sector = strtoupper(trim((string) ($_GET['sector'] ?? '')));
$sector = isset($sectors[$sector]) ? $sector : '';
$dateFrom = trim((string) ($_GET['date_from'] ?? ''));
$dateTo = trim((string) ($_GET['date_to'] ?? ''));
$dateFrom = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom) ? $dateFrom : '';
$dateTo = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo) ? $dateTo : '';

$filterQuery = array_filter([
    'q' => $search,
    'sector' => $sector,
    'date_from' => $dateFrom,
    'date_to' => $dateTo,
], static fn ($value) => $value !== '');

if ($hasTable && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $token = (string) ($_POST['csrf_token'] ?? '');
    if (!hash_equals((string) $_SESSION['kpk_admin_csrf'], $token)) {
        $_SESSION['error'] = 'Token keamanan tidak valid.';
    } else {
        $action = (string) ($_POST['action'] ?? '');
        $id = (int) ($_POST['id'] ?? 0);

        if ($action === 'delete' && $id > 0) {
            $stmt = $conn->prepare('DELETE FROM klinik_pemberi_kerja_submissions WHERE id = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $_SESSION['success'] = $stmt->affected_rows > 0 ? 'Data Karirhub HR Clinic berhasil dihapus.' : 'Data tidak ditemukan.';
            $stmt->close();
        } elseif ($action === 'update' && $id > 0) {
            $companyName = trim((string) ($_POST['company_name'] ?? ''));
            $sectorCode = strtoupper(trim((string) ($_POST['company_sector_code'] ?? '')));
            $location = trim((string) ($_POST['company_location'] ?? ''));
            $pic = trim((string) ($_POST['company_pic'] ?? ''));
            $whatsapp = trim((string) ($_POST['pic_whatsapp'] ?? ''));
            $challenges = trim((string) ($_POST['company_challenges'] ?? ''));

            if ($companyName === '' || !isset($sectors[$sectorCode]) || $location === '' || $pic === '' || $whatsapp === '' || $challenges === '') {
                $_SESSION['error'] = 'Seluruh field wajib diisi.';
            } else {
                $sectorName = $sectors[$sectorCode];
                $stmt = $conn->prepare('UPDATE klinik_pemberi_kerja_submissions SET company_name=?, company_sector_code=?, company_sector_name=?, company_location=?, company_pic=?, pic_whatsapp=?, company_challenges=?, updated_at=NOW() WHERE id=?');
                $stmt->bind_param('sssssssi', $companyName, $sectorCode, $sectorName, $location, $pic, $whatsapp, $challenges, $id);
                $stmt->execute();
                $_SESSION['success'] = 'Data Karirhub HR Clinic berhasil diperbarui.';
                $stmt->close();
            }
        }
    }

    $redirect = 'klinik_pemberi_kerja' . ($filterQuery ? ('?' . http_build_query($filterQuery)) : '');
    header('Location: ' . $redirect);
    exit;
}

$where = ['1=1'];
$types = '';
$params = [];
if ($search !== '') {
    $where[] = '(company_name LIKE ? OR company_location LIKE ? OR company_pic LIKE ? OR pic_whatsapp LIKE ? OR company_challenges LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like, $like, $like);
    $types .= 'sssss';
}
if ($sector !== '') {
    $where[] = 'company_sector_code = ?';
    $params[] = $sector;
    $types .= 's';
}
if ($dateFrom !== '') {
    $where[] = 'DATE(created_at) >= ?';
    $params[] = $dateFrom;
    $types .= 's';
}
if ($dateTo !== '') {
    $where[] = 'DATE(created_at) <= ?';
    $params[] = $dateTo;
    $types .= 's';
}
$whereSql = ' WHERE ' . implode(' AND ', $where);

if ($hasTable && ($_GET['export'] ?? '') === 'csv') {
    $exportRows = kpk_query($conn, 'SELECT id, created_at, company_name, company_sector_code, company_sector_name, company_location, company_pic, pic_whatsapp, company_challenges FROM klinik_pemberi_kerja_submissions' . $whereSql . ' ORDER BY id DESC', $types, $params);
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="klinik_pemberi_kerja_' . date('Y-m-d') . '.csv"');
    echo "\xEF\xBB\xBF";
    $output = fopen('php://output', 'w');
    fputcsv($output, ['ID', 'Tanggal', 'Nama Perusahaan', 'Kode KBLI 2025', 'Sektor Perusahaan', 'Lokasi Perusahaan', 'PIC Perusahaan', 'Kontak PIC (WA)', 'Kendala Perusahaan']);
    foreach ($exportRows as $row) {
        fputcsv($output, array_values($row));
    }
    fclose($output);
    exit;
}

$rows = [];
$total = 0;
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 25;
$totalPages = 1;
if ($hasTable) {
    $countRows = kpk_query($conn, 'SELECT COUNT(*) AS total FROM klinik_pemberi_kerja_submissions' . $whereSql, $types, $params);
    $total = (int) ($countRows[0]['total'] ?? 0);
    $totalPages = max(1, (int) ceil($total / $perPage));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $perPage;
    $rows = kpk_query(
        $conn,
        'SELECT * FROM klinik_pemberi_kerja_submissions' . $whereSql . " ORDER BY id DESC LIMIT $perPage OFFSET $offset",
        $types,
        $params
    );
}

$exportUrl = 'klinik_pemberi_kerja?' . http_build_query(array_merge($filterQuery, ['export' => 'csv']));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Karirhub HR Clinic | Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body class="bg-light">
<?php include __DIR__ . '/navbar.php'; ?>
<main class="container-fluid px-3 px-xl-5 py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h1 class="h3 mb-1">Karirhub HR Clinic</h1>
            <div class="text-muted">Pendampingan Pemberi Kerja dalam Penggunaan KarirHub<?php echo $activeDb ? ' • Database: ' . kpk_h($activeDb) : ''; ?></div>
        </div>
        <?php if ($hasTable): ?>
            <a class="btn btn-success" href="<?php echo kpk_h($exportUrl); ?>"><i class="bi bi-file-earmark-spreadsheet me-1"></i>Export CSV</a>
        <?php endif; ?>
    </div>

    <?php if (!$hasTable): ?>
        <div class="alert alert-warning">Tabel <code>klinik_pemberi_kerja_submissions</code> belum tersedia. Jalankan migrasi Laravel terlebih dahulu.</div>
    <?php else: ?>
        <?php if (isset($_SESSION['success'])): ?><div class="alert alert-success"><?php echo kpk_h($_SESSION['success']); unset($_SESSION['success']); ?></div><?php endif; ?>
        <?php if (isset($_SESSION['error'])): ?><div class="alert alert-danger"><?php echo kpk_h($_SESSION['error']); unset($_SESSION['error']); ?></div><?php endif; ?>

        <div class="row g-3 mb-3">
            <div class="col-sm-6 col-lg-3">
                <div class="card border-0 shadow-sm"><div class="card-body">
                    <div class="text-muted small">Total Permohonan</div>
                    <div class="fs-3 fw-bold"><?php echo number_format($total); ?></div>
                </div></div>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <form method="get" class="row g-2 align-items-end">
                    <div class="col-lg-4">
                        <label class="form-label">Pencarian</label>
                        <input class="form-control" name="q" value="<?php echo kpk_h($search); ?>" placeholder="Perusahaan, lokasi, PIC, WA, atau kendala">
                    </div>
                    <div class="col-lg-3">
                        <label class="form-label">Sektor KBLI 2025</label>
                        <select class="form-select" name="sector">
                            <option value="">Semua sektor</option>
                            <?php foreach ($sectors as $code => $name): ?>
                                <option value="<?php echo kpk_h($code); ?>" <?php echo $sector === $code ? 'selected' : ''; ?>><?php echo kpk_h($code . ' — ' . $name); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4 col-lg-2">
                        <label class="form-label">Dari tanggal</label>
                        <input type="date" class="form-control" name="date_from" value="<?php echo kpk_h($dateFrom); ?>">
                    </div>
                    <div class="col-md-4 col-lg-2">
                        <label class="form-label">Sampai tanggal</label>
                        <input type="date" class="form-control" name="date_to" value="<?php echo kpk_h($dateTo); ?>">
                    </div>
                    <div class="col-md-4 col-lg-1 d-flex gap-2">
                        <button class="btn btn-primary" type="submit" title="Filter"><i class="bi bi-search"></i></button>
                        <a class="btn btn-outline-secondary" href="klinik_pemberi_kerja" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
                    </div>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Tanggal</th>
                            <th>Perusahaan</th>
                            <th>Sektor KBLI 2025</th>
                            <th>Lokasi</th>
                            <th>PIC</th>
                            <th>Kendala</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($rows)): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">Belum ada data Karirhub HR Clinic.</td></tr>
                    <?php else: foreach ($rows as $row): ?>
                        <tr>
                            <td class="text-nowrap"><?php echo kpk_h($row['created_at']); ?></td>
                            <td><strong><?php echo kpk_h($row['company_name']); ?></strong></td>
                            <td><span class="badge text-bg-primary"><?php echo kpk_h($row['company_sector_code']); ?></span> <?php echo kpk_h($row['company_sector_name']); ?></td>
                            <td><?php echo kpk_h($row['company_location']); ?></td>
                            <td><?php echo kpk_h($row['company_pic']); ?><br><a href="https://wa.me/<?php echo kpk_h(preg_replace('/^0/', '62', preg_replace('/\D+/', '', $row['pic_whatsapp']))); ?>" target="_blank" rel="noopener"><?php echo kpk_h($row['pic_whatsapp']); ?></a></td>
                            <td style="min-width:260px"><?php echo nl2br(kpk_h($row['company_challenges'])); ?></td>
                            <td>
                                <div class="d-flex gap-1">
                                    <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="modal" data-bs-target="#editModal"
                                        data-id="<?php echo (int) $row['id']; ?>"
                                        data-company-name="<?php echo kpk_h($row['company_name']); ?>"
                                        data-sector="<?php echo kpk_h($row['company_sector_code']); ?>"
                                        data-location="<?php echo kpk_h($row['company_location']); ?>"
                                        data-pic="<?php echo kpk_h($row['company_pic']); ?>"
                                        data-whatsapp="<?php echo kpk_h($row['pic_whatsapp']); ?>"
                                        data-challenges="<?php echo kpk_h($row['company_challenges']); ?>"
                                        title="Edit"><i class="bi bi-pencil-square"></i></button>
                                    <form method="post" onsubmit="return confirm('Hapus data Karirhub HR Clinic ini?');">
                                        <input type="hidden" name="csrf_token" value="<?php echo kpk_h($_SESSION['kpk_admin_csrf']); ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo (int) $row['id']; ?>">
                                        <button class="btn btn-sm btn-outline-danger" type="submit" title="Hapus"><i class="bi bi-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($totalPages > 1): ?>
                <div class="card-footer bg-white d-flex justify-content-between align-items-center">
                    <span class="text-muted small">Halaman <?php echo $page; ?> dari <?php echo $totalPages; ?></span>
                    <div class="btn-group">
                        <a class="btn btn-sm btn-outline-primary <?php echo $page <= 1 ? 'disabled' : ''; ?>" href="?<?php echo kpk_h(http_build_query(array_merge($filterQuery, ['page' => max(1, $page - 1)]))); ?>">Sebelumnya</a>
                        <a class="btn btn-sm btn-outline-primary <?php echo $page >= $totalPages ? 'disabled' : ''; ?>" href="?<?php echo kpk_h(http_build_query(array_merge($filterQuery, ['page' => min($totalPages, $page + 1)]))); ?>">Berikutnya</a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</main>

<div class="modal fade" id="editModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form method="post">
                <div class="modal-header"><h5 class="modal-title">Edit Data Karirhub HR Clinic</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?php echo kpk_h($_SESSION['kpk_admin_csrf']); ?>">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="id" id="edit_id">
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label">Nama Perusahaan</label><input class="form-control" name="company_name" id="edit_company_name" required></div>
                        <div class="col-md-6"><label class="form-label">Sektor KBLI 2025</label><select class="form-select" name="company_sector_code" id="edit_sector" required><?php foreach ($sectors as $code => $name): ?><option value="<?php echo kpk_h($code); ?>"><?php echo kpk_h($code . ' — ' . $name); ?></option><?php endforeach; ?></select></div>
                        <div class="col-12"><label class="form-label">Lokasi Perusahaan</label><input class="form-control" name="company_location" id="edit_location" required></div>
                        <div class="col-md-6"><label class="form-label">PIC Perusahaan</label><input class="form-control" name="company_pic" id="edit_pic" required></div>
                        <div class="col-md-6"><label class="form-label">Kontak PIC (WA)</label><input class="form-control" name="pic_whatsapp" id="edit_whatsapp" required></div>
                        <div class="col-12"><label class="form-label">Kendala Perusahaan</label><textarea class="form-control" name="company_challenges" id="edit_challenges" rows="5" required></textarea></div>
                    </div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
            </form>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('editModal')?.addEventListener('show.bs.modal', function (event) {
    var button = event.relatedTarget;
    document.getElementById('edit_id').value = button.dataset.id || '';
    document.getElementById('edit_company_name').value = button.dataset.companyName || '';
    document.getElementById('edit_sector').value = button.dataset.sector || '';
    document.getElementById('edit_location').value = button.dataset.location || '';
    document.getElementById('edit_pic').value = button.dataset.pic || '';
    document.getElementById('edit_whatsapp').value = button.dataset.whatsapp || '';
    document.getElementById('edit_challenges').value = button.dataset.challenges || '';
});
</script>
</body>
</html>
<?php if ($conn instanceof mysqli) { $conn->close(); } ?>
