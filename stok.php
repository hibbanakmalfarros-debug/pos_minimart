<?php
require_once 'config/config.php';
requireRole(['admin', 'gudang']);

require_once 'models/Barang.php';

$database = new Database();
$db = $database->getConnection();

$barang = new Barang($db);

$message = '';
$message_type = '';

// Reset filter & search jika tombol Reset ditekan
if (isset($_GET['reset'])) {
    header('Location: stok.php');
    exit();
}

// Handle stock adjustment
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'adjust_stock') {
    $barang_id = (int)sanitizeInput($_POST['barang_id']);
    $adjustment = (float)sanitizeInput($_POST['adjustment']);
    $reason = sanitizeInput($_POST['reason']);

    if ($barang_id > 0 && $adjustment != 0 && $barang->updateStok($barang_id, $adjustment)) {
        $message = 'Stok berhasil disesuaikan!';
        $message_type = 'success';
    } else {
        $message = 'Gagal menyesuaikan stok! Pastikan barang dan jumlah penyesuaian valid.';
        $message_type = 'error';
    }
}

$filter = $_GET['filter'] ?? 'all';
$allowed_filters = ['all', 'low_stock', 'expired', 'expiring_soon'];
if (!in_array($filter, $allowed_filters, true)) {
    $filter = 'all';
}

$search = trim((string)($_GET['search'] ?? ''));

$whereClauses = [];
$params = [];

switch ($filter) {
    case 'low_stock':
        $whereClauses[] = "b.stok <= b.stok_minimum";
        $orderBy = "b.nama_barang ASC";
        break;
    case 'expired':
        $whereClauses[] = "b.tanggal_expired IS NOT NULL AND b.tanggal_expired <= CURDATE()";
        $orderBy = "b.nama_barang ASC";
        break;
    case 'expiring_soon':
        $whereClauses[] = "b.tanggal_expired IS NOT NULL AND b.tanggal_expired <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) AND b.tanggal_expired > CURDATE()";
        $orderBy = "b.tanggal_expired ASC";
        break;
    default:
        $orderBy = "b.nama_barang ASC";
        break;
}

if ($search !== '') {
    $whereClauses[] = "(b.nama_barang LIKE :search OR b.kode_barang LIKE :search OR k.nama_kategori LIKE :search)";
    $params[':search'] = '%' . $search . '%';
}

$query = "SELECT b.*, k.nama_kategori
          FROM barang b
          LEFT JOIN kategori_barang k ON b.kategori_id = k.id";

if (!empty($whereClauses)) {
    $query .= " WHERE " . implode(" AND ", $whereClauses);
}

$query .= " ORDER BY " . $orderBy;

$stmt = $db->prepare($query);
foreach ($params as $key => $val) {
    $stmt->bindValue($key, $val, PDO::PARAM_STR);
}
$stmt->execute();

$barang_stmt = $barang->readAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Stok - <?php echo htmlspecialchars(APP_NAME); ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/dynamic.php">
    <style>
        .sidebar i,
        .sidebar svg,
        .sidebar .menu-icon,
        .sidebar .nav-icon,
        .sidebar .icon,
        nav.sidebar i,
        nav.sidebar svg,
        aside i,
        aside svg {
            display: none !important;
        }

        .main-content,
        .main-content *,
        .main-content *::before,
        .main-content *::after {
            animation: none !important;
            transition: none !important;
        }

        .dashboard-card,
        .dashboard-card:hover,
        .table-container,
        .table-container:hover,
        .btn,
        .btn:hover {
            transform: none !important;
        }

        .filter-form-row {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: flex-end;
        }

        .filter-form-row .form-group {
            margin-bottom: 0;
            min-width: 180px;
            flex: 1 1 180px;
        }

        .filter-actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .table-responsive {
            width: 100%;
            overflow-x: auto;
        }
    </style>
</head>
<body>
    <div class="main-container">
        <?php
        $role = $_SESSION['user_role'];
        require_once 'sidebar.php';
        ?>

        <main class="main-content">
            <header class="top-nav">
                <h1>Manajemen Stok</h1>
                <div class="user-info">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($_SESSION['nama_lengkap'], 0, 1)); ?>
                    </div>
                    <div class="user-details">
                        <div class="user-name"><?php echo htmlspecialchars($_SESSION['nama_lengkap']); ?></div>
                        <div class="user-role"><?php echo ucfirst(htmlspecialchars($_SESSION['user_role'])); ?></div>
                    </div>
                </div>
            </header>

            <div class="content">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo htmlspecialchars($message_type); ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <div class="form-container">
                    <h3>Filter & Pencarian Stok</h3>
                    <form method="GET" id="stokFilterForm" class="filter-form-row">
                        <div class="form-group">
                            <label for="filter">Filter Kondisi</label>
                            <select id="filter" name="filter" onchange="this.form.submit()">
                                <option value="all" <?php echo $filter === 'all' ? 'selected' : ''; ?>>Semua Barang</option>
                                <option value="low_stock" <?php echo $filter === 'low_stock' ? 'selected' : ''; ?>>Stok Minimum</option>
                                <option value="expired" <?php echo $filter === 'expired' ? 'selected' : ''; ?>>Sudah Expired</option>
                                <option value="expiring_soon" <?php echo $filter === 'expiring_soon' ? 'selected' : ''; ?>>Akan Expired (30 hari)</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="search">Cari Nama / Kode / Kategori</label>
                            <input type="text" id="search" name="search"
                                   value="<?php echo htmlspecialchars($search); ?>"
                                   placeholder="Nama, kode, atau kategori barang">
                        </div>
                        <div class="filter-actions">
                            <button type="submit" class="btn btn-primary">Filter</button>
                            <a href="stok.php" id="resetStokBtn" class="btn btn-secondary" onclick="resetStokFilter(event)">Reset</a>
                        </div>
                    </form>
                </div>

                <div class="form-container">
                    <h3>Penyesuaian Stok</h3>
                    <form method="POST">
                        <input type="hidden" name="action" value="adjust_stock">

                        <div class="form-row">
                            <div class="form-group">
                                <label for="barang_id">Pilih Barang</label>
                                <select id="barang_id" name="barang_id" required>
                                    <option value="">Pilih barang</option>
                                    <?php while ($bRow = $barang_stmt->fetch(PDO::FETCH_ASSOC)): ?>
                                        <option value="<?php echo (int)$bRow['id']; ?>">
                                            <?php echo htmlspecialchars($bRow['nama_barang'] . ' (Stok: ' . $bRow['stok'] . ')'); ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="adjustment">Penyesuaian</label>
                                <input type="number" id="adjustment" name="adjustment" required
                                       placeholder="+/- jumlah stok" step="1">
                                <small>Gunakan tanda + untuk menambah, - untuk mengurangi</small>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="reason">Alasan Penyesuaian</label>
                            <textarea id="reason" name="reason" rows="2" required
                                      placeholder="Contoh: Koreksi stok, kerusakan barang, dll"></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary">Sesuaikan Stok</button>
                    </form>
                </div>

                <div class="table-container">
                    <div class="table-header">
                        <h3 class="table-title">Daftar Stok Barang</h3>
                    </div>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Kode</th>
                                    <th>Nama Barang</th>
                                    <th>Kategori</th>
                                    <th>Stok</th>
                                    <th>Stok Min</th>
                                    <th>Status</th>
                                    <th>Expired</th>
                                    <th>Harga Beli</th>
                                    <th>Harga Jual</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $rows = $stmt->fetchAll(PDO::FETCH_ASSOC); ?>
                                <?php if (empty($rows)): ?>
                                    <tr>
                                        <td colspan="9" style="text-align: center; padding: 20px; color: #666;">
                                            Tidak ada data stok yang sesuai dengan filter atau pencarian
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($rows as $row): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['kode_barang']); ?></td>
                                        <td><?php echo htmlspecialchars($row['nama_barang']); ?></td>
                                        <td><?php echo htmlspecialchars($row['nama_kategori'] ?? '-'); ?></td>
                                        <td>
                                            <span class="badge <?php echo $row['stok'] <= $row['stok_minimum'] ? 'badge-danger' : 'badge-success'; ?>">
                                                <?php echo htmlspecialchars($row['stok']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($row['stok_minimum']); ?></td>
                                        <td>
                                            <?php
                                            if ($row['stok'] <= 0) {
                                                echo '<span class="badge badge-danger">Habis</span>';
                                            } elseif ($row['stok'] <= $row['stok_minimum']) {
                                                echo '<span class="badge badge-warning">Minimal</span>';
                                            } else {
                                                echo '<span class="badge badge-success">Aman</span>';
                                            }
                                            ?>
                                        </td>
                                        <td>
                                            <?php
                                            if ($row['tanggal_expired']) {
                                                $expired = strtotime($row['tanggal_expired']);
                                                $now = time();
                                                $days_left = ($expired - $now) / (60 * 60 * 24);

                                                if ($days_left < 0) {
                                                    echo '<span class="badge badge-danger">Expired</span>';
                                                } elseif ($days_left <= 30) {
                                                    echo '<span class="badge badge-warning">' . date('d/m/Y', $expired) . '</span>';
                                                } else {
                                                    echo date('d/m/Y', $expired);
                                                }
                                            } else {
                                                echo '-';
                                            }
                                            ?>
                                        </td>
                                        <td><?php echo formatCurrency($row['harga_beli']); ?></td>
                                        <td><?php echo formatCurrency($row['harga_jual']); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        function resetStokFilter(event) {
            event.preventDefault();
            const filterSelect = document.getElementById('filter');
            const searchInput = document.getElementById('search');
            if (filterSelect) {
                filterSelect.value = 'all';
            }
            if (searchInput) {
                searchInput.value = '';
            }
            window.location.href = 'stok.php';
        }
    </script>
</body>
</html>