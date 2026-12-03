<?php
require_once 'config/config.php';
requireRole(['admin']);

require_once 'models/Customer.php';

$database = new Database();
$db = $database->getConnection();

$customer = new Customer($db);

$message = '';
$message_type = '';

function validateTelepon(string $telepon): bool {
    $cleaned = preg_replace('/[\s\-\(\)]+/', '', trim($telepon));
    if ($cleaned === '') {
        return true;
    }
    return (bool)preg_match('/^\+?[0-9]{8,15}$/', $cleaned);
}

function validateEmailAddress(string $email): bool {
    $trimmed = trim($email);
    if ($trimmed === '') {
        return true;
    }
    return filter_var($trimmed, FILTER_VALIDATE_EMAIL) !== false;
}

if ($_POST) {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'create':
                $namaInput = trim((string)sanitizeInput($_POST['nama_customer'] ?? ''));
                $alamatInput = trim((string)sanitizeInput($_POST['alamat'] ?? ''));
                $teleponInput = trim((string)sanitizeInput($_POST['telepon'] ?? ''));
                $emailInput = trim((string)sanitizeInput($_POST['email'] ?? ''));

                if ($namaInput === '') {
                    $message = 'Nama customer wajib diisi!';
                    $message_type = 'error';
                } elseif (!validateTelepon($teleponInput)) {
                    $message = 'Format nomor telepon tidak valid! Gunakan 8-15 digit angka (contoh: 081234567890).';
                    $message_type = 'error';
                } elseif (!validateEmailAddress($emailInput)) {
                    $message = 'Format email tidak valid! Contoh: pelanggan@email.com';
                    $message_type = 'error';
                } else {
                    $customer->nama_customer = $namaInput;
                    $customer->alamat = $alamatInput;
                    $customer->telepon = $teleponInput;
                    $customer->email = $emailInput;

                    if ($customer->create()) {
                        $message = 'Customer berhasil ditambahkan!';
                        $message_type = 'success';
                    } else {
                        $message = 'Gagal menambahkan customer!';
                        $message_type = 'error';
                    }
                }
                break;

            case 'update':
                $idInput = (int)sanitizeInput($_POST['id'] ?? 0);
                $namaInput = trim((string)sanitizeInput($_POST['nama_customer'] ?? ''));
                $alamatInput = trim((string)sanitizeInput($_POST['alamat'] ?? ''));
                $teleponInput = trim((string)sanitizeInput($_POST['telepon'] ?? ''));
                $emailInput = trim((string)sanitizeInput($_POST['email'] ?? ''));

                if ($idInput <= 0 || $namaInput === '') {
                    $message = 'Data customer tidak valid atau nama masih kosong!';
                    $message_type = 'error';
                } elseif (!validateTelepon($teleponInput)) {
                    $message = 'Format nomor telepon tidak valid! Gunakan 8-15 digit angka (contoh: 081234567890).';
                    $message_type = 'error';
                } elseif (!validateEmailAddress($emailInput)) {
                    $message = 'Format email tidak valid! Contoh: pelanggan@email.com';
                    $message_type = 'error';
                } else {
                    $customer->id = $idInput;
                    $customer->nama_customer = $namaInput;
                    $customer->alamat = $alamatInput;
                    $customer->telepon = $teleponInput;
                    $customer->email = $emailInput;

                    if ($customer->update()) {
                        $message = 'Customer berhasil diperbarui!';
                        $message_type = 'success';
                    } else {
                        $message = 'Gagal memperbarui customer!';
                        $message_type = 'error';
                    }
                }
                break;

            case 'delete':
                $customer->id = (int)sanitizeInput($_POST['id'] ?? 0);
                if ($customer->delete()) {
                    $message = 'Customer berhasil dihapus!';
                    $message_type = 'success';
                } else {
                    $message = 'Gagal menghapus customer!';
                    $message_type = 'error';
                }
                break;
        }
    }
}

$search = trim((string)($_GET['search'] ?? ''));

$stmt = $customer->readAll();
$customer_rows = [];
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    if ($search !== '') {
        $needle = strtolower($search);
        $matchNama = stripos((string)($row['nama_customer'] ?? ''), $needle) !== false;
        $matchTelepon = stripos((string)($row['telepon'] ?? ''), $needle) !== false;
        $matchEmail = stripos((string)($row['email'] ?? ''), $needle) !== false;
        $matchAlamat = stripos((string)($row['alamat'] ?? ''), $needle) !== false;

        if (!$matchNama && !$matchTelepon && !$matchEmail && !$matchAlamat) {
            continue;
        }
    }
    $customer_rows[] = $row;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer - <?php echo htmlspecialchars(APP_NAME); ?></title>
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

        .field-hint {
            display: block;
            margin-top: 4px;
            font-size: 0.78rem;
            color: #6b7280;
        }

        .search-bar-row {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
        }

        .search-bar-row input {
            flex: 1 1 240px;
            min-width: 200px;
        }

        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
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
                <h1>Customer</h1>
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
                    <h2>Tambah Customer Baru</h2>
                    <form method="POST" onsubmit="return validateCustomerForm('telepon', 'email')">
                        <input type="hidden" name="action" value="create">

                        <div class="form-row">
                            <div class="form-group">
                                <label for="nama_customer">Nama Customer</label>
                                <input type="text" id="nama_customer" name="nama_customer"
                                       placeholder="Contoh: Raka Pratama" required>
                                <small class="field-hint">Contoh: Raka Pratama</small>
                            </div>
                            <div class="form-group">
                                <label for="telepon">Telepon</label>
                                <input type="text" id="telepon" name="telepon"
                                       placeholder="Contoh: 081234567890" pattern="^\+?[0-9\s\-\(\)]{8,18}$">
                                <small class="field-hint">Contoh: 081234567890 (8-15 digit angka)</small>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="email">Email</label>
                                <input type="email" id="email" name="email"
                                       placeholder="Contoh: raka.pratama@email.com">
                                <small class="field-hint">Contoh: raka.pratama@email.com</small>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="alamat">Alamat</label>
                            <textarea id="alamat" name="alamat" rows="3"
                                      placeholder="Contoh: Jl. Melati No. 12, Karawang Barat"></textarea>
                            <small class="field-hint">Contoh: Jl. Melati No. 12, Karawang Barat</small>
                        </div>

                        <button type="submit" class="btn btn-primary">Tambah Customer</button>
                    </form>
                </div>

                <div class="table-container">
                    <div class="table-header">
                        <h3 class="table-title">Daftar Customer</h3>
                        <form method="GET" class="search-bar-row">
                            <input type="text" id="search" name="search"
                                   value="<?php echo htmlspecialchars($search); ?>"
                                   placeholder="Cari nama, telepon, email, atau alamat...">
                            <button type="submit" class="btn btn-primary btn-sm">Cari</button>
                            <?php if ($search !== ''): ?>
                                <a href="customer.php" class="btn btn-secondary btn-sm">Reset</a>
                            <?php endif; ?>
                        </form>
                    </div>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nama Customer</th>
                                    <th>Alamat</th>
                                    <th>Telepon</th>
                                    <th>Email</th>
                                    <th>Tanggal Dibuat</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($customer_rows)): ?>
                                    <tr>
                                        <td colspan="7" style="text-align: center; padding: 20px; color: #6b7280;">
                                            <?php echo $search !== '' ? 'Tidak ada data customer yang cocok dengan pencarian.' : 'Belum ada data customer.'; ?>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($customer_rows as $row): ?>
                                    <tr>
                                        <td><?php echo (int)$row['id']; ?></td>
                                        <td><?php echo htmlspecialchars($row['nama_customer']); ?></td>
                                        <td><?php echo htmlspecialchars($row['alamat'] ?: '-'); ?></td>
                                        <td><?php echo htmlspecialchars($row['telepon'] ?: '-'); ?></td>
                                        <td><?php echo htmlspecialchars($row['email'] ?: '-'); ?></td>
                                        <td><?php echo !empty($row['created_at']) ? date('d/m/Y', strtotime($row['created_at'])) : '-'; ?></td>
                                        <td>
                                            <button type="button"
                                                    onclick='editcustomer(<?php echo json_encode($row, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>)'
                                                    class="btn btn-warning btn-sm">Edit</button>
                                            <button type="button"
                                                    onclick="deletecustomer(<?php echo (int)$row['id']; ?>)"
                                                    class="btn btn-danger btn-sm">Hapus</button>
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
        <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 30px; border-radius: 10px; width: 90%; max-width: 600px; max-height: 90%; overflow-y: auto;">
            <h2>Edit Customer</h2>
            <form method="POST" id="editForm" onsubmit="return validateCustomerForm('edit_telepon', 'edit_email')">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" id="edit_id">

                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_nama_customer">Nama Customer</label>
                        <input type="text" id="edit_nama_customer" name="nama_customer"
                               placeholder="Contoh: Raka Pratama" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_telepon">Telepon</label>
                        <input type="text" id="edit_telepon" name="telepon"
                               placeholder="Contoh: 081234567890" pattern="^\+?[0-9\s\-\(\)]{8,18}$">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_email">Email</label>
                        <input type="email" id="edit_email" name="email"
                               placeholder="Contoh: raka.pratama@email.com">
                    </div>
                </div>

                <div class="form-group">
                    <label for="edit_alamat">Alamat</label>
                    <textarea id="edit_alamat" name="alamat" rows="3"
                              placeholder="Contoh: Jl. Melati No. 12, Karawang Barat"></textarea>
                </div>

                <div style="display: flex; gap: 10px;">
                    <button type="submit" class="btn btn-primary">Update</button>
                    <button type="button" onclick="closeEditModal()" class="btn btn-secondary">Batal</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function validateCustomerForm(teleponId, emailId) {
            const teleponEl = document.getElementById(teleponId);
            const emailEl = document.getElementById(emailId);

            if (teleponEl) {
                const rawPhone = teleponEl.value.trim();
                if (rawPhone !== '') {
                    const digitsOnly = rawPhone.replace(/[\s\-\(\)]+/g, '');
                    if (!/^\+?[0-9]{8,15}$/.test(digitsOnly)) {
                        alert('Format nomor telepon tidak valid. Gunakan 8-15 digit angka (contoh: 081234567890).');
                        teleponEl.focus();
                        return false;
                    }
                }
            }

            if (emailEl) {
                const rawEmail = emailEl.value.trim();
                if (rawEmail !== '' && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(rawEmail)) {
                    alert('Format email tidak valid. Contoh: raka.pratama@email.com');
                    emailEl.focus();
                    return false;
                }
            }

            return true;
        }

        function editcustomer(data) {
            document.getElementById('edit_id').value = data.id;
            document.getElementById('edit_nama_customer').value = data.nama_customer || '';
            document.getElementById('edit_alamat').value = data.alamat || '';
            document.getElementById('edit_telepon').value = data.telepon || '';
            document.getElementById('edit_email').value = data.email || '';
            document.getElementById('editModal').style.display = 'block';
        }

        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
        }

        function deletecustomer(id) {
            if (confirm('Apakah Anda yakin ingin menghapus customer ini?')) {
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