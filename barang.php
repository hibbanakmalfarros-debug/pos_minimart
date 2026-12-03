<?php
require_once 'config/config.php';
requireRole(['admin', 'gudang']);

require_once 'models/Barang.php';
require_once 'models/KategoriBarang.php';

$database = new Database();
$db = $database->getConnection();

$barang = new Barang($db);
$kategori = new KategoriBarang($db);

$message = '';
$message_type = '';
$selected_kategori_id = '';
$max_kategori_tampil = 6;

function generateNextKodeBarang(PDO $db): string {
    $prefix = 'BRG-' . date('Ymd') . '-';
    $like = $prefix . '%';

    $query = "SELECT MAX(kode_barang) AS max_kode FROM barang WHERE kode_barang LIKE :prefix";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':prefix', $like);
    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    $nextSeq = 1;
    if (!empty($row['max_kode'])) {
        $lastNum = (int)substr($row['max_kode'], strlen($prefix));
        $nextSeq = $lastNum + 1;
    }

    do {
        $candidate = $prefix . str_pad((string)$nextSeq, 4, '0', STR_PAD_LEFT);
        $checkStmt = $db->prepare("SELECT COUNT(*) FROM barang WHERE kode_barang = :kode");
        $checkStmt->bindParam(':kode', $candidate);
        $checkStmt->execute();
        $exists = (int)$checkStmt->fetchColumn() > 0;
        if ($exists) {
            $nextSeq++;
        }
    } while ($exists);

    return $candidate;
}

if ($_POST) {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'quick_add_kategori':
                $nama_kategori = trim((string)sanitizeInput($_POST['nama_kategori_baru'] ?? ''));
                $deskripsi_kategori = trim((string)sanitizeInput($_POST['deskripsi_kategori_baru'] ?? ''));

                if ($nama_kategori === '') {
                    $message = 'Nama kategori baru tidak boleh kosong!';
                    $message_type = 'error';
                } else {
                    $kategori->nama_kategori = $nama_kategori;
                    $kategori->deskripsi = $deskripsi_kategori;

                    if ($kategori->create()) {
                        $newCatId = $db->lastInsertId();
                        if (!$newCatId) {
                            $catLookup = $db->prepare("SELECT id FROM kategori_barang WHERE nama_kategori = :nama ORDER BY id DESC LIMIT 1");
                            $catLookup->bindParam(':nama', $nama_kategori);
                            $catLookup->execute();
                            $newCatId = $catLookup->fetchColumn();
                        }
                        if ($newCatId) {
                            $selected_kategori_id = (string)$newCatId;
                        }
                        $message = 'Kategori "' . $nama_kategori . '" berhasil ditambahkan dan dipilih!';
                        $message_type = 'success';
                    } else {
                        $message = 'Gagal menambahkan kategori baru!';
                        $message_type = 'error';
                    }
                }
                break;

            case 'create':
                $inputKode = trim((string)sanitizeInput($_POST['kode_barang'] ?? ''));
                $barang->kode_barang = $inputKode !== '' ? $inputKode : generateNextKodeBarang($db);
                $barang->nama_barang = sanitizeInput($_POST['nama_barang']);
                $barang->kategori_id = sanitizeInput($_POST['kategori_id']);
                $barang->satuan = sanitizeInput($_POST['satuan']);
                $barang->harga_beli = sanitizeInput($_POST['harga_beli']);
                $barang->harga_jual = sanitizeInput($_POST['harga_jual']);
                $barang->diskon = sanitizeInput($_POST['diskon'] ?? 0);
                $barang->stok = sanitizeInput($_POST['stok']);
                $barang->stok_minimum = sanitizeInput($_POST['stok_minimum']);
                $barang->tanggal_expired = sanitizeInput($_POST['tanggal_expired']);
                $barang->deskripsi = sanitizeInput($_POST['deskripsi']);

                if ($barang->create()) {
                    $message = 'Data barang berhasil ditambahkan dengan kode ' . $barang->kode_barang . '!';
                    $message_type = 'success';
                } else {
                    $message = 'Gagal menambahkan data barang!';
                    $message_type = 'error';
                }
                break;

            case 'update':
                $barang->id = sanitizeInput($_POST['id']);
                $barang->kode_barang = sanitizeInput($_POST['kode_barang']);
                $barang->nama_barang = sanitizeInput($_POST['nama_barang']);
                $barang->kategori_id = sanitizeInput($_POST['kategori_id']);
                $barang->satuan = sanitizeInput($_POST['satuan']);
                $barang->harga_beli = sanitizeInput($_POST['harga_beli']);
                $barang->harga_jual = sanitizeInput($_POST['harga_jual']);
                $barang->diskon = sanitizeInput($_POST['diskon'] ?? 0);
                $barang->stok = sanitizeInput($_POST['stok']);
                $barang->stok_minimum = sanitizeInput($_POST['stok_minimum']);
                $barang->tanggal_expired = sanitizeInput($_POST['tanggal_expired']);
                $barang->deskripsi = sanitizeInput($_POST['deskripsi']);

                if ($barang->update()) {
                    $message = 'Data barang berhasil diperbarui!';
                    $message_type = 'success';
                } else {
                    $message = 'Gagal memperbarui data barang!';
                    $message_type = 'error';
                }
                break;

            case 'delete':
                $barang->id = sanitizeInput($_POST['id']);
                if ($barang->delete()) {
                    $message = 'Data barang berhasil dihapus!';
                    $message_type = 'success';
                } else {
                    $message = 'Gagal menghapus data barang!';
                    $message_type = 'error';
                }
                break;
        }
    }
}

$auto_kode_barang = generateNextKodeBarang($db);

$stmt = $barang->readAll();
$barang_rows = [];
$low_stock_items = [];

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $barang_rows[] = $row;
    if ((float)($row['stok'] ?? 0) <= (float)($row['stok_minimum'] ?? 0)) {
        $low_stock_items[] = $row;
    }
}

$kategori_stmt = $kategori->readAll();
$all_kategori = [];
while ($catRow = $kategori_stmt->fetch(PDO::FETCH_ASSOC)) {
    $all_kategori[] = $catRow;
}

$kategori_list = array_slice($all_kategori, 0, $max_kategori_tampil);
if ($selected_kategori_id !== '') {
    $alreadyIncluded = false;
    foreach ($kategori_list as $itemCat) {
        if ((string)$itemCat['id'] === $selected_kategori_id) {
            $alreadyIncluded = true;
            break;
        }
    }
    if (!$alreadyIncluded) {
        foreach ($all_kategori as $itemCat) {
            if ((string)$itemCat['id'] === $selected_kategori_id) {
                $kategori_list[count($kategori_list) - 1] = $itemCat;
                break;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Barang - <?php echo htmlspecialchars(APP_NAME); ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/dynamic.php">
    <style>
        .kode-input-row {
            display: flex;
            gap: 8px;
            align-items: center;
        }

        .kode-input-row input {
            flex: 1;
            background: #f9fafb;
        }

        .kategori-select-row {
            display: flex;
            gap: 8px;
            align-items: center;
        }

        .kategori-select-row select {
            flex: 1;
        }

        .quick-category-box {
            display: none;
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-radius: 8px;
            padding: 14px;
            margin-bottom: 16px;
        }

        .quick-category-box.active {
            display: block;
        }

        .stock-alert-banner {
            background: #fef2f2;
            border: 1px solid #fecaca;
            border-left: 4px solid #dc2626;
            color: #991b1b;
            border-radius: 8px;
            padding: 14px 16px;
            margin-bottom: 18px;
        }

        .stock-alert-banner h4 {
            margin: 0 0 6px;
            font-size: 0.98rem;
            color: #991b1b;
        }

        .stock-alert-banner p {
            margin: 0 0 8px;
            font-size: 0.9rem;
        }

        .stock-alert-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }

        .stock-alert-tag {
            background: #ffffff;
            border: 1px solid #fca5a5;
            color: #991b1b;
            padding: 3px 9px;
            border-radius: 999px;
            font-size: 0.8rem;
            font-weight: 600;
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
                <h1>Data Barang</h1>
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

                <?php if (!empty($low_stock_items)): ?>
                    <div class="stock-alert-banner" role="alert">
                        <h4>Peringatan Stok Minimum (<?php echo count($low_stock_items); ?> Barang)</h4>
                        <p>Barang berikut sudah mencapai atau berada di bawah batas stok minimum dan perlu segera dilakukan restok:</p>
                        <div class="stock-alert-tags">
                            <?php foreach ($low_stock_items as $lowItem): ?>
                                <span class="stock-alert-tag">
                                    <?php echo htmlspecialchars($lowItem['nama_barang']); ?>
                                    (Stok: <?php echo htmlspecialchars($lowItem['stok']); ?> / Min: <?php echo htmlspecialchars($lowItem['stok_minimum']); ?>)
                                </span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="form-container">
                    <h2>Tambah Barang Baru</h2>
                    <form method="POST">
                        <input type="hidden" name="action" value="create">

                        <div class="form-row">
                            <div class="form-group">
                                <label for="kode_barang">Kode Barang (Otomatis)</label>
                                <div class="kode-input-row">
                                    <input type="text" id="kode_barang" name="kode_barang"
                                           value="<?php echo htmlspecialchars($auto_kode_barang); ?>" readonly required>
                                    <button type="button" class="btn btn-secondary btn-sm" onclick="regenerateKodeBarang()">
                                        Buat Ulang
                                    </button>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="nama_barang">Nama Barang</label>
                                <input type="text" id="nama_barang" name="nama_barang" required>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="kategori_id">Kategori</label>
                                <div class="kategori-select-row">
                                    <select id="kategori_id" name="kategori_id" required>
                                        <option value="">Pilih Kategori</option>
                                        <?php foreach ($kategori_list as $catRow): ?>
                                            <?php $isSelected = ($selected_kategori_id !== '' && (string)$catRow['id'] === $selected_kategori_id) ? 'selected' : ''; ?>
                                            <option value="<?php echo (int)$catRow['id']; ?>" <?php echo $isSelected; ?>>
                                                <?php echo htmlspecialchars($catRow['nama_kategori']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="button" class="btn btn-secondary btn-sm" onclick="toggleQuickCategory()">
                                        + Kategori Baru
                                    </button>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="satuan">Satuan</label>
                                <input type="text" id="satuan" name="satuan" required placeholder="cth: pcs, botol, sachet, kg">
                            </div>
                        </div>

                        <div id="quickCategoryBox" class="quick-category-box">
                            <h4 style="margin: 0 0 10px; color: #14532d; font-size: 0.95rem;">Tambah Kategori Baru</h4>
                            <div class="form-row">
                                <div class="form-group" style="margin-bottom: 8px;">
                                    <label for="nama_kategori_baru">Nama Kategori</label>
                                    <input type="text" id="nama_kategori_baru" name="nama_kategori_baru"
                                           placeholder="cth: Minuman, Snack, Sembako">
                                </div>
                                <div class="form-group" style="margin-bottom: 8px;">
                                    <label for="deskripsi_kategori_baru">Deskripsi (Opsional)</label>
                                    <input type="text" id="deskripsi_kategori_baru" name="deskripsi_kategori_baru"
                                           placeholder="Keterangan singkat kategori">
                                </div>
                            </div>
                            <div style="display: flex; gap: 8px;">
                                <button type="submit" name="action" value="quick_add_kategori" class="btn btn-primary btn-sm">
                                    Simpan Kategori
                                </button>
                                <button type="button" class="btn btn-secondary btn-sm" onclick="toggleQuickCategory()">
                                    Batal
                                </button>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="harga_beli">Harga Beli</label>
                                <input type="number" id="harga_beli" name="harga_beli" required min="0" step="100">
                            </div>
                            <div class="form-group">
                                <label for="harga_jual">Harga Jual</label>
                                <input type="number" id="harga_jual" name="harga_jual" required min="0" step="100">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="diskon">Diskon Default (Rp)</label>
                                <input type="number" id="diskon" name="diskon" min="0" step="100" value="0">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="stok">Stok</label>
                                <input type="number" id="stok" name="stok" required min="0">
                            </div>
                            <div class="form-group">
                                <label for="stok_minimum">Stok Minimum</label>
                                <input type="number" id="stok_minimum" name="stok_minimum" required min="0">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="tanggal_expired">Tanggal Expired</label>
                                <input type="date" id="tanggal_expired" name="tanggal_expired">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="deskripsi">Deskripsi</label>
                            <textarea id="deskripsi" name="deskripsi" rows="3"></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary">Tambah Barang</button>
                    </form>
                </div>

                <div class="table-container">
                    <div class="table-header">
                        <h3 class="table-title">Daftar Barang</h3>
                    </div>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Nama Barang</th>
                                <th>Kategori</th>
                                <th>Satuan</th>
                                <th>Harga Beli</th>
                                <th>Harga Jual</th>
                                <th>Diskon</th>
                                <th>Stok</th>
                                <th>Stok Min</th>
                                <th>Expired</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($barang_rows as $row): ?>
                            <?php $isLowStock = (float)($row['stok'] ?? 0) <= (float)($row['stok_minimum'] ?? 0); ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['kode_barang']); ?></td>
                                <td><?php echo htmlspecialchars($row['nama_barang']); ?></td>
                                <td><?php echo htmlspecialchars($row['nama_kategori']); ?></td>
                                <td><?php echo htmlspecialchars($row['satuan']); ?></td>
                                <td><?php echo formatCurrency($row['harga_beli']); ?></td>
                                <td><?php echo formatCurrency($row['harga_jual']); ?></td>
                                <td><?php echo formatCurrency($row['diskon'] ?? 0); ?></td>
                                <td>
                                    <span class="badge <?php echo $isLowStock ? 'badge-danger' : 'badge-success'; ?>">
                                        <?php echo htmlspecialchars($row['stok']); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($row['stok_minimum']); ?></td>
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
                                <td>
                                    <button type="button" onclick='editbarang(<?php echo json_encode($row, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>)'
                                            class="btn btn-warning btn-sm">Edit</button>
                                    <button type="button" onclick="deletebarang(<?php echo (int)$row['id']; ?>)"
                                            class="btn btn-danger btn-sm">Hapus</button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000;">
        <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 30px; border-radius: 10px; width: 90%; max-width: 600px; max-height: 90%; overflow-y: auto;">
            <h2>Edit Barang</h2>
            <form method="POST" id="editForm">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" id="edit_id">

                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_kode_barang">Kode Barang</label>
                        <input type="text" id="edit_kode_barang" name="kode_barang" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_nama_barang">Nama Barang</label>
                        <input type="text" id="edit_nama_barang" name="nama_barang" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_kategori_id">Kategori</label>
                        <select id="edit_kategori_id" name="kategori_id" required>
                            <?php foreach ($kategori_list as $catRow): ?>
                                <option value="<?php echo (int)$catRow['id']; ?>"><?php echo htmlspecialchars($catRow['nama_kategori']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="edit_satuan">Satuan</label>
                        <input type="text" id="edit_satuan" name="satuan" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_harga_beli">Harga Beli</label>
                        <input type="number" id="edit_harga_beli" name="harga_beli" required min="0" step="100">
                    </div>
                    <div class="form-group">
                        <label for="edit_harga_jual">Harga Jual</label>
                        <input type="number" id="edit_harga_jual" name="harga_jual" required min="0" step="100">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_diskon">Diskon Default (Rp)</label>
                        <input type="number" id="edit_diskon" name="diskon" min="0" step="100" value="0">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_stok">Stok</label>
                        <input type="number" id="edit_stok" name="stok" required min="0">
                    </div>
                    <div class="form-group">
                        <label for="edit_stok_minimum">Stok Minimum</label>
                        <input type="number" id="edit_stok_minimum" name="stok_minimum" required min="0">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_tanggal_expired">Tanggal Expired</label>
                        <input type="date" id="edit_tanggal_expired" name="tanggal_expired">
                    </div>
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
        function regenerateKodeBarang() {
            const now = new Date();
            const yyyy = now.getFullYear();
            const mm = String(now.getMonth() + 1).padStart(2, '0');
            const dd = String(now.getDate()).padStart(2, '0');
            const rand = String(Math.floor(1000 + Math.random() * 9000));
            document.getElementById('kode_barang').value = `BRG-${yyyy}${mm}${dd}-${rand}`;
        }

        function toggleQuickCategory() {
            const box = document.getElementById('quickCategoryBox');
            box.classList.toggle('active');
            if (box.classList.contains('active')) {
                const input = document.getElementById('nama_kategori_baru');
                if (input) {
                    input.focus();
                }
            }
        }

        function editbarang(data) {
            document.getElementById('edit_id').value = data.id;
            document.getElementById('edit_kode_barang').value = data.kode_barang;
            document.getElementById('edit_nama_barang').value = data.nama_barang;
            document.getElementById('edit_kategori_id').value = data.kategori_id;
            document.getElementById('edit_satuan').value = data.satuan;
            document.getElementById('edit_harga_beli').value = data.harga_beli;
            document.getElementById('edit_harga_jual').value = data.harga_jual;
            document.getElementById('edit_diskon').value = data.diskon || 0;
            document.getElementById('edit_stok').value = data.stok;
            document.getElementById('edit_stok_minimum').value = data.stok_minimum;
            document.getElementById('edit_tanggal_expired').value = data.tanggal_expired || '';
            document.getElementById('edit_deskripsi').value = data.deskripsi || '';
            document.getElementById('editModal').style.display = 'block';
        }

        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
        }

        function deletebarang(id) {
            if (confirm('Apakah Anda yakin ingin menghapus data barang ini?')) {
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