<?php
require_once 'config/config.php';
requireRole(['admin', 'gudang']);

require_once 'models/Pembelian.php';
require_once 'models/Vendor.php';
require_once 'models/Barang.php';

$database = new Database();
$db = $database->getConnection();

$pembelian = new Pembelian($db);
$vendor = new Vendor($db);
$barang = new Barang($db);

$message = '';
$message_type = '';

if ($_POST) {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'create':
                try {
                    $db->beginTransaction();

                    $vendor_id = sanitizeInput($_POST['vendor_id'] ?? '');
                    $tanggal_pembelian = sanitizeInput($_POST['tanggal_pembelian'] ?? date('Y-m-d'));
                    $items = json_decode($_POST['items'] ?? '[]', true);

                    if (empty($vendor_id)) {
                        throw new Exception('Silakan pilih vendor terlebih dahulu.');
                    }

                    if (!is_array($items) || empty($items)) {
                        throw new Exception('Data item pembelian belum lengkap atau masih kosong.');
                    }

                    $calculated_total = 0;
                    foreach ($items as $item) {
                        $qty = (float)($item['quantity'] ?? 0);
                        $price = (float)($item['price'] ?? 0);
                        if (empty($item['id']) || $qty <= 0 || $price <= 0) {
                            throw new Exception('Pastikan setiap item memiliki barang, jumlah, dan harga yang valid.');
                        }
                        $calculated_total += ($qty * $price);
                    }

                    $pembelian->no_faktur = $pembelian->generateNoFaktur();
                    $pembelian->vendor_id = $vendor_id;
                    $pembelian->user_id = $_SESSION['user_id'];
                    $pembelian->total_harga = $calculated_total;
                    $pembelian->tanggal_pembelian = $tanggal_pembelian;
                    $pembelian->status = 'pending';

                    $pembelian_id = $pembelian->create();

                    if (!$pembelian_id) {
                        throw new Exception('Gagal membuat pembelian');
                    }

                    foreach ($items as $item) {
                        $qty = (float)$item['quantity'];
                        $price = (float)$item['price'];
                        $subtotal = $qty * $price;

                        $detail_query = "INSERT INTO detail_pembelian (pembelian_id, barang_id, jumlah, harga_satuan, subtotal)
                                         VALUES (:pembelian_id, :barang_id, :jumlah, :harga_satuan, :subtotal)";
                        $detail_stmt = $db->prepare($detail_query);
                        $detail_stmt->bindParam(':pembelian_id', $pembelian_id);
                        $detail_stmt->bindParam(':barang_id', $item['id']);
                        $detail_stmt->bindParam(':jumlah', $qty);
                        $detail_stmt->bindParam(':harga_satuan', $price);
                        $detail_stmt->bindParam(':subtotal', $subtotal);

                        if (!$detail_stmt->execute()) {
                            throw new Exception('Gagal menyimpan detail pembelian');
                        }
                    }

                    $db->commit();
                    $message = 'Notifikasi: Pembelian dengan no. faktur ' . $pembelian->no_faktur . ' berhasil disimpan!';
                    $message_type = 'success';
                } catch (Exception $e) {
                    $db->rollBack();
                    $message = 'Error: ' . $e->getMessage();
                    $message_type = 'error';
                }
                break;

            case 'complete':
                $pembelian_id = sanitizeInput($_POST['id']);

                try {
                    $db->beginTransaction();

                    $pembelian->updateStatus($pembelian_id, 'completed');

                    $detail_stmt = $pembelian->getDetailPembelian($pembelian_id);
                    while ($row = $detail_stmt->fetch(PDO::FETCH_ASSOC)) {
                        $barang->updateStok($row['barang_id'], $row['jumlah']);
                    }

                    $db->commit();
                    $message = 'Pembelian berhasil diselesaikan dan stok barang telah diperbarui!';
                    $message_type = 'success';
                } catch (Exception $e) {
                    $db->rollBack();
                    $message = 'Error: ' . $e->getMessage();
                    $message_type = 'error';
                }
                break;
        }
    }
}

$stmt = $pembelian->readAll();
$vendor_stmt = $vendor->readAll();
$barang_stmt = $barang->readAll();
$barang_list = [];
while ($bRow = $barang_stmt->fetch(PDO::FETCH_ASSOC)) {
    $barang_list[] = $bRow;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembelian - <?php echo htmlspecialchars(APP_NAME); ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/dynamic.php">
    <style>
        .item-row {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr auto;
            gap: 10px;
            margin-bottom: 10px;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 6px;
            background: #fafafa;
            align-items: center;
        }

        @media (max-width: 768px) {
            .item-row {
                grid-template-columns: 1fr;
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
                <h1>Pembelian Barang</h1>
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
                    <h2>Tambah Pembelian Baru</h2>
                    <form method="POST" id="pembelianForm" onsubmit="return handleFormSubmit(event)">
                        <input type="hidden" name="action" value="create">
                        <input type="hidden" name="items" id="itemsInput">
                        <input type="hidden" name="total_harga" id="totalHargaInput">

                        <div class="form-row">
                            <div class="form-group">
                                <label for="vendor_id">Vendor</label>
                                <select id="vendor_id" name="vendor_id" required>
                                    <option value="">Pilih vendor</option>
                                    <?php while ($row = $vendor_stmt->fetch(PDO::FETCH_ASSOC)): ?>
                                        <option value="<?php echo (int)$row['id']; ?>"><?php echo htmlspecialchars($row['nama_vendor']); ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="tanggal_pembelian">Tanggal Pembelian</label>
                                <input type="date" id="tanggal_pembelian" name="tanggal_pembelian"
                                       value="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Items Pembelian</label>
                            <div id="itemsContainer">
                                <div class="item-row">
                                    <select class="barang-select" onchange="loadbarangInfo(this)">
                                        <option value="">Pilih barang</option>
                                        <?php foreach ($barang_list as $bRow): ?>
                                            <option value="<?php echo (int)$bRow['id']; ?>"
                                                    data-harga="<?php echo htmlspecialchars($bRow['harga_beli']); ?>"
                                                    data-nama="<?php echo htmlspecialchars($bRow['nama_barang']); ?>">
                                                <?php echo htmlspecialchars($bRow['nama_barang']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <input type="number" class="quantity-input" placeholder="Jumlah" min="1"
                                           oninput="calculateSubtotal(this)" onchange="calculateSubtotal(this)">
                                    <input type="number" class="price-input" placeholder="Harga" min="0" step="100"
                                           oninput="calculateSubtotal(this)" onchange="calculateSubtotal(this)">
                                    <input type="number" class="subtotal-input" placeholder="Subtotal" readonly>
                                    <button type="button" onclick="removeItem(this)" class="btn btn-danger btn-sm">Hapus</button>
                                </div>
                            </div>
                            <button type="button" onclick="addItem()" class="btn btn-success" style="margin-top: 6px;">Tambah Item</button>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label>Total Harga (Otomatis):</label>
                                <input type="text" id="totalDisplay" value="Rp 0" readonly style="font-weight: bold; font-size: 16px; background: #f3f4f6;">
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary">Simpan Pembelian</button>
                    </form>
                </div>

                <div class="table-container">
                    <div class="table-header">
                        <h3 class="table-title">Daftar Pembelian</h3>
                    </div>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>No. Faktur</th>
                                <th>Vendor</th>
                                <th>Total Harga</th>
                                <th>Tanggal</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $stmt->fetch(PDO::FETCH_ASSOC)): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['no_faktur']); ?></td>
                                <td><?php echo htmlspecialchars($row['nama_vendor']); ?></td>
                                <td><?php echo formatCurrency($row['total_harga']); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($row['tanggal_pembelian'])); ?></td>
                                <td>
                                    <span class="badge <?php echo $row['status'] === 'completed' ? 'badge-success' : 'badge-warning'; ?>">
                                        <?php echo ucfirst(htmlspecialchars($row['status'])); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($row['status'] === 'pending'): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="complete">
                                            <input type="hidden" name="id" value="<?php echo (int)$row['id']; ?>">
                                            <button type="submit" class="btn btn-success btn-sm"
                                                    onclick="return confirm('Konfirmasi penerimaan barang?')">
                                                Terima
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    <a href="struk_pembelian.php?id=<?php echo (int)$row['id']; ?>"
                                       class="btn btn-info btn-sm" target="_blank">Struk</a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <script>
        function getBarangOptionsHtml() {
            const firstSelect = document.querySelector('.barang-select');
            return firstSelect ? firstSelect.innerHTML : '<option value="">Pilih barang</option>';
        }

        function addItem() {
            const container = document.getElementById('itemsContainer');
            const newItem = document.createElement('div');
            newItem.className = 'item-row';

            newItem.innerHTML = `
                <select class="barang-select" onchange="loadbarangInfo(this)">
                    ${getBarangOptionsHtml()}
                </select>
                <input type="number" class="quantity-input" placeholder="Jumlah" min="1"
                       oninput="calculateSubtotal(this)" onchange="calculateSubtotal(this)">
                <input type="number" class="price-input" placeholder="Harga" min="0" step="100"
                       oninput="calculateSubtotal(this)" onchange="calculateSubtotal(this)">
                <input type="number" class="subtotal-input" placeholder="Subtotal" readonly>
                <button type="button" onclick="removeItem(this)" class="btn btn-danger btn-sm">Hapus</button>
            `;

            container.appendChild(newItem);
            calculateTotal();
        }

        function removeItem(button) {
            const rows = document.querySelectorAll('.item-row');
            if (rows.length <= 1) {
                alert('Minimal harus ada 1 item pembelian.');
                return;
            }

            const row = button.closest('.item-row');
            const select = row.querySelector('.barang-select');
            const namaBarang = select && select.value
                ? select.options[select.selectedIndex].text.trim()
                : 'item ini';

            if (confirm(`Apakah Anda yakin ingin menghapus "${namaBarang}" dari daftar pembelian?`)) {
                row.remove();
                calculateTotal();
            }
        }

        function loadbarangInfo(select) {
            const option = select.options[select.selectedIndex];
            const row = select.closest('.item-row');
            const priceInput = row.querySelector('.price-input');
            const qtyInput = row.querySelector('.quantity-input');

            if (option && option.value) {
                if (!priceInput.value || parseFloat(priceInput.value) === 0) {
                    priceInput.value = option.dataset.harga || 0;
                }
                if (!qtyInput.value || parseFloat(qtyInput.value) <= 0) {
                    qtyInput.value = 1;
                }
            }
            calculateSubtotal(select);
        }

        function calculateSubtotal(element) {
            const row = element.closest('.item-row');
            const quantity = parseFloat(row.querySelector('.quantity-input').value) || 0;
            const price = parseFloat(row.querySelector('.price-input').value) || 0;
            const subtotal = Math.max(0, quantity * price);

            row.querySelector('.subtotal-input').value = subtotal;
            calculateTotal();
        }

        function calculateTotal() {
            let total = 0;
            const validItems = [];

            document.querySelectorAll('.item-row').forEach(row => {
                const select = row.querySelector('.barang-select');
                const quantity = parseFloat(row.querySelector('.quantity-input').value) || 0;
                const price = parseFloat(row.querySelector('.price-input').value) || 0;
                const subtotal = Math.max(0, quantity * price);

                row.querySelector('.subtotal-input').value = subtotal;

                if (select.value && quantity > 0 && price > 0) {
                    total += subtotal;
                    validItems.push({
                        id: select.value,
                        quantity: quantity,
                        price: price,
                        subtotal: subtotal
                    });
                }
            });

            document.getElementById('totalDisplay').value = 'Rp ' + new Intl.NumberFormat('id-ID').format(total);
            document.getElementById('totalHargaInput').value = total;
            document.getElementById('itemsInput').value = JSON.stringify(validItems);
            return validItems;
        }

        function handleFormSubmit(event) {
            const vendorSelect = document.getElementById('vendor_id');
            if (!vendorSelect.value) {
                alert('Silakan pilih vendor terlebih dahulu.');
                vendorSelect.focus();
                return false;
            }

            const rows = Array.from(document.querySelectorAll('.item-row'));
            const validItems = calculateTotal();

            let hasIncompleteRow = false;
            rows.forEach(row => {
                const barangId = row.querySelector('.barang-select').value;
                const qty = parseFloat(row.querySelector('.quantity-input').value) || 0;
                const price = parseFloat(row.querySelector('.price-input').value) || 0;
                const anyFilled = barangId !== '' || qty > 0 || price > 0;
                const allComplete = barangId !== '' && qty > 0 && price > 0;
                if (anyFilled && !allComplete) {
                    hasIncompleteRow = true;
                }
            });

            if (validItems.length === 0 || hasIncompleteRow) {
                const lanjut = confirm(
                    'Data item pembelian belum lengkap (masih ada barang, jumlah, atau harga yang kosong/belum valid). Tetap lanjutkan proses simpan?'
                );
                if (!lanjut) {
                    event.preventDefault();
                    return false;
                }
            }

            return true;
        }

        document.addEventListener('DOMContentLoaded', function() {
            calculateTotal();
        });
    </script>
</body>
</html>