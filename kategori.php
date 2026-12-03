<?php
require_once 'config/config.php';
requireRole(['admin']);

require_once 'models/KategoriBarang.php';

$database = new Database();
$db = $database->getConnection();

$kategori = new KategoriBarang($db);

$message = '';
$message_type = '';

if ($_POST) {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'create':
                $kategori->nama_kategori = sanitizeInput($_POST['nama_kategori']);
                $kategori->deskripsi = sanitizeInput($_POST['deskripsi']);

                if ($kategori->create()) {
                    $message = 'Kategori barang berhasil ditambahkan!';
                    $message_type = 'success';
                } else {
                    $message = 'Gagal menambahkan kategori barang!';
                    $message_type = 'error';
                }
                break;

            case 'update':
                $kategori->id = sanitizeInput($_POST['id']);
                $kategori->nama_kategori = sanitizeInput($_POST['nama_kategori']);
                $kategori->deskripsi = sanitizeInput($_POST['deskripsi']);

                if ($kategori->update()) {
                    $message = 'Kategori barang berhasil diperbarui!';
                    $message_type = 'success';
                } else {
                    $message = 'Gagal memperbarui kategori barang!';
                    $message_type = 'error';
                }
                break;

            case 'delete':
                $kategori->id = sanitizeInput($_POST['id']);
                if ($kategori->delete()) {
                    $message = 'Kategori barang berhasil dihapus!';
                    $message_type = 'success';
                } else {
                    $message = 'Gagal menghapus kategori barang!';
                    $message_type = 'error';
                }
                break;
        }
    }
}

$stmt = $kategori->readAll();
$kategori_rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kategori Barang - <?php echo htmlspecialchars(APP_NAME); ?></title>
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

        .form-container,
        .form-container:hover,
        .table-container,
        .table-container:hover,
        .btn,
        .btn:hover {
            transform: none !important;
        }

        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }

        .table-responsive {
            width: 100%;
            overflow-x: auto;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.92rem;
        }

        .table th,
        .table td {
            padding: 10px 14px;
            text-align: left;
            vertical-align: middle;
            line-height: 1.45;
        }

        .table th.col-id,
        .table td.col-id {
            width: 70px;
        }

        .table th.col-date,
        .table td.col-date {
            width: 140px;
            white-space: nowrap;
        }

        .table th.col-action,
        .table td.col-action {
            width: 150px;
            white-space: nowrap;
        }

        .action-buttons {
            display: flex;
            gap: 6px;
            align-items: center;
        }

        .print-header {
            display: none;
        }

        @media print {
            body {
                background: #ffffff !important;
                color: #111827 !important;
            }

            .sidebar,
            .top-nav,
            .form-container,
            .btn,
            .no-print {
                display: none !important;
            }

            .main-content {
                margin-left: 0 !important;
                width: 100% !important;
            }

            .content {
                padding: 0 !important;
            }

            .print-header {
                display: block;
                margin-bottom: 16px;
                padding-bottom: 10px;
                border-bottom: 2px solid #14532d;
            }

            .print-header h2 {
                margin: 0 0 4px;
                font-size: 18px;
                color: #14532d;
            }

            .print-header p {
                margin: 0;
                font-size: 12px;
                color: #4b5563;
            }

            .table-container {
                box-shadow: none !important;
                border: 1px solid #d1d5db !important;
                border-radius: 0 !important;
            }

            .table th,
            .table td {
                padding: 8px 10px;
                font-size: 12px;
                border: 1px solid #d1d5db;
            }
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
                <h1>Kategori Barang</h1>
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
                <div class="print-header">
                    <h2>Daftar Kategori Barang - <?php echo htmlspecialchars(APP_NAME); ?></h2>
                    <p>Dicetak pada: <?php echo date('d/m/Y H:i'); ?> WIB</p>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-<?php echo htmlspecialchars($message_type); ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <div class="form-container">
                    <h2>Tambah Kategori Baru</h2>
                    <form method="POST">
                        <input type="hidden" name="action" value="create">

                        <div class="form-row">
                            <div class="form-group">
                                <label for="nama_kategori">Nama Kategori</label>
                                <input type="text" id="nama_kategori" name="nama_kategori" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="deskripsi">Deskripsi</label>
                            <textarea id="deskripsi" name="deskripsi" rows="3"></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary">Tambah Kategori</button>
                    </form>
                </div>

                <div class="table-container">
                    <div class="table-header">
                        <h3 class="table-title">Daftar Kategori Barang</h3>
                        <button type="button" onclick="window.print()" class="btn btn-secondary btn-sm no-print">Cetak Daftar</button>
                    </div>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th class="col-id">ID</th>
                                    <th>Nama Kategori</th>
                                    <th>Deskripsi</th>
                                    <th class="col-date">Tanggal Dibuat</th>
                                    <th class="col-action no-print">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($kategori_rows)): ?>
                                    <tr>
                                        <td colspan="5" style="text-align: center; padding: 20px; color: #6b7280;">
                                            Belum ada data kategori barang
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($kategori_rows as $row): ?>
                                    <tr>
                                        <td class="col-id"><?php echo (int)$row['id']; ?></td>
                                        <td><?php echo htmlspecialchars($row['nama_kategori']); ?></td>
                                        <td><?php echo htmlspecialchars($row['deskripsi'] ?: '-'); ?></td>
                                        <td class="col-date"><?php echo !empty($row['created_at']) ? date('d/m/Y', strtotime($row['created_at'])) : '-'; ?></td>
                                        <td class="col-action no-print">
                                            <div class="action-buttons">
                                                <button type="button"
                                                        onclick='editKategori(<?php echo json_encode($row, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>)'
                                                        class="btn btn-warning btn-sm">Edit</button>
                                                <button type="button"
                                                        onclick="deleteKategori(<?php echo (int)$row['id']; ?>)"
                                                        class="btn btn-danger btn-sm">Hapus</button>
                                            </div>
                                        </td>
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

    <div id="editModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000;">
        <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 30px; border-radius: 10px; width: 90%; max-width: 500px;">
            <h2>Edit Kategori</h2>
            <form method="POST" id="editForm">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" id="edit_id">

                <div class="form-group">
                    <label for="edit_nama_kategori">Nama Kategori</label>
                    <input type="text" id="edit_nama_kategori" name="nama_kategori" required>
                </div>

                <div class="form-group">
                    <label for="edit_deskripsi">Deskripsi</label>
                    <textarea id="edit_deskripsi" name="deskripsi" rows="3"></textarea>
                </div>

                <div style="display: flex; gap: 10px;">
                    <button type="submit" class="btn btn-primary">Update</button>
                    <button type="button" onclick="closeEditModal()" class="btn btn-secondary">Batal</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function editKategori(data) {
            document.getElementById('edit_id').value = data.id;
            document.getElementById('edit_nama_kategori').value = data.nama_kategori;
            document.getElementById('edit_deskripsi').value = data.deskripsi || '';
            document.getElementById('editModal').style.display = 'block';
        }

        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
        }

        function deleteKategori(id) {
            if (confirm('Apakah Anda yakin ingin menghapus kategori ini?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="${id}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        document.getElementById('editModal').onclick = function(e) {
            if (e.target === this) {
                closeEditModal();
            }
        };
    </script>
</body>
</html>