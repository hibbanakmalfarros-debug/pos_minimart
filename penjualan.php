<?php
require_once 'config/config.php';
requireRole(['admin', 'kasir']);

require_once 'models/Barang.php';
require_once 'models/Penjualan.php';
require_once 'models/Customer.php';
require_once 'models/Pengaturan.php';

$database = new Database();
$db = $database->getConnection();

$barang = new Barang($db);
$penjualan = new Penjualan($db);
$customer = new Customer($db);
$pengaturan = new Pengaturan($db);

$ppn_persen = floatval($pengaturan->get('ppn_persen') ?? 10);

$message = '';
$message_type = '';

function getDefaultWebProductImage($name = '', $code = '') {
    $text = strtolower(trim($name . ' ' . $code));

    if (strpos($text, 'aqua') !== false || strpos($text, 'air') !== false || strpos($text, 'mineral') !== false || strpos($text, 'botol') !== false) {
        return 'https://images.unsplash.com/photo-1523362628745-0c100150b504?auto=format&fit=crop&w=600&q=80';
    }
    if (strpos($text, 'chitato') !== false || strpos($text, 'snack') !== false || strpos($text, 'keripik') !== false || strpos($text, 'chips') !== false) {
        return 'https://images.unsplash.com/photo-1566478989037-eec170784d0b?auto=format&fit=crop&w=600&q=80';
    }
    if (strpos($text, 'gula') !== false || strpos($text, 'beras') !== false || strpos($text, 'tepung') !== false || strpos($text, 'sembako') !== false) {
        return 'https://images.unsplash.com/photo-1586201375761-83865001e31c?auto=format&fit=crop&w=600&q=80';
    }
    if (strpos($text, 'indomie') !== false || strpos($text, 'mie') !== false || strpos($text, 'mi ') !== false || strpos($text, 'noodle') !== false) {
        return 'https://images.unsplash.com/photo-1612929633738-8fe44f7ec841?auto=format&fit=crop&w=600&q=80';
    }
    if (strpos($text, 'kopi') !== false || strpos($text, 'kapal api') !== false || strpos($text, 'coffee') !== false) {
        return 'https://images.unsplash.com/photo-1559056199-641a0ac8b55e?auto=format&fit=crop&w=600&q=80';
    }
    if (strpos($text, 'minyak') !== false || strpos($text, 'goreng') !== false || strpos($text, 'oil') !== false) {
        return 'https://images.unsplash.com/photo-1474979266404-7eaacbcd87c5?auto=format&fit=crop&w=600&q=80';
    }

    return 'https://images.unsplash.com/photo-1604719312566-8912e9227c6a?auto=format&fit=crop&w=600&q=80';
}

function resolveProductImageUrl($rawImage, $name = '', $code = '') {
    $rawImage = trim((string)$rawImage);
    if ($rawImage !== '' && preg_match('#^https?://#i', $rawImage)) {
        return $rawImage;
    }

    return getDefaultWebProductImage($name, $code);
}

// Handle AJAX requests
if (isset($_GET['action'])) {
    header('Content-Type: application/json');

    switch ($_GET['action']) {
        case 'search_barang':
            $keyword = sanitizeInput($_GET['keyword'] ?? '');
            $stmt = $barang->search($keyword);
            $results = [];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $possibleImg = $row['gambar'] ?? ($row['foto'] ?? ($row['image'] ?? ''));
                $name = $row['nama_barang'] ?? '';
                $code = $row['kode_barang'] ?? '';
                $row['gambar_url'] = resolveProductImageUrl($possibleImg, $name, $code);
                $row['fallback_url'] = getDefaultWebProductImage($name, $code);
                $results[] = $row;
            }
            echo json_encode($results);
            exit;

        case 'get_barang':
            $barang_id = sanitizeInput($_GET['barang_id'] ?? '');
            $barang->id = $barang_id;
            if ($barang->readOne()) {
                $possibleImg = $barang->gambar ?? ($barang->foto ?? '');
                echo json_encode([
                    'id' => $barang->id,
                    'kode_barang' => $barang->kode_barang,
                    'nama_barang' => $barang->nama_barang,
                    'harga_jual' => $barang->harga_jual,
                    'diskon' => $barang->diskon ?? 0,
                    'stok' => $barang->stok,
                    'gambar_url' => resolveProductImageUrl($possibleImg, $barang->nama_barang, $barang->kode_barang),
                    'fallback_url' => getDefaultWebProductImage($barang->nama_barang, $barang->kode_barang)
                ]);
            } else {
                echo json_encode(['error' => 'barang tidak ditemukan']);
            }
            exit;
    }
}

// Handle transaction submission
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'process_transaction') {
    try {
        $db->beginTransaction();

        $penjualan->no_transaksi = $penjualan->generateNoTransaksi();
        $penjualan->user_id = $_SESSION['user_id'];
        $penjualan->customer_id = !empty($_POST['customer_id']) ? sanitizeInput($_POST['customer_id']) : null;
        $penjualan->diskon = sanitizeInput($_POST['diskon']);
        $penjualan->ppn = sanitizeInput($_POST['ppn']);
        $penjualan->total_harga = sanitizeInput($_POST['total_harga']);
        $penjualan->total_bayar = sanitizeInput($_POST['total_bayar']);
        $penjualan->kembalian = sanitizeInput($_POST['kembalian']);
        $penjualan->note = !empty($_POST['note']) ? sanitizeInput($_POST['note']) : null;

        if (!$penjualan->create()) {
            throw new Exception('Gagal membuat transaksi');
        }

        $penjualan_id = $db->lastInsertId();

        $items = json_decode($_POST['items'], true);
        if (!is_array($items) || empty($items)) {
            throw new Exception('Keranjang belanja kosong atau tidak valid');
        }

        foreach ($items as $item) {
            $detail_query = "INSERT INTO detail_penjualan (penjualan_id, barang_id, jumlah, harga_satuan, diskon, subtotal)
                             VALUES (:penjualan_id, :barang_id, :jumlah, :harga_satuan, :diskon, :subtotal)";
            $detail_stmt = $db->prepare($detail_query);
            $detail_stmt->bindParam(':penjualan_id', $penjualan_id);
            $detail_stmt->bindParam(':barang_id', $item['id']);
            $detail_stmt->bindParam(':jumlah', $item['quantity']);
            $detail_stmt->bindParam(':harga_satuan', $item['price']);
            $item_diskon = isset($item['diskon']) ? $item['diskon'] : 0;
            $detail_stmt->bindParam(':diskon', $item_diskon);
            $detail_stmt->bindParam(':subtotal', $item['subtotal']);

            if (!$detail_stmt->execute()) {
                throw new Exception('Gagal menyimpan detail penjualan');
            }

            $barang->updateStok($item['id'], -$item['quantity']);
        }

        $db->commit();

        header('Location: struk.php?id=' . $penjualan_id);
        exit();
    } catch (Exception $e) {
        $db->rollBack();
        $message = 'Error: ' . $e->getMessage();
        $message_type = 'error';
    }
}

$customer_stmt = $customer->readAll();
$customer_stmt->execute();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Penjualan - <?php echo htmlspecialchars(APP_NAME); ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/dynamic.php">
    <style>
        .pos-container {
            display: grid;
            grid-template-columns: 1fr 400px;
            gap: 20px;
            min-height: calc(100vh - 130px);
        }

        .product-section {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            padding: 20px;
            max-height: calc(100vh - 130px);
            overflow-y: auto;
        }

        .cart-section {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            padding: 20px;
            display: flex;
            flex-direction: column;
        }

        .search-box {
            margin-bottom: 18px;
        }

        .search-box input {
            width: 100%;
            padding: 11px 14px;
            border: 1.5px solid #d1d5db;
            border-radius: 8px;
            font-size: 15px;
        }

        .search-box input:focus {
            outline: none;
            border-color: #16a34a;
            box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.12);
        }

        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(185px, 1fr));
            gap: 14px;
        }

        .product-card {
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 12px;
            cursor: pointer;
            transition: all 0.2s ease;
            background: #ffffff;
            display: flex;
            flex-direction: column;
        }

        .product-card:hover {
            border-color: #16a34a;
            box-shadow: 0 4px 12px rgba(22, 163, 74, 0.14);
            transform: translateY(-2px);
        }

        .product-image-wrap {
            width: 100%;
            height: 115px;
            border-radius: 8px;
            background: #f0fdf4;
            border: 1px solid #dcfce7;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            margin-bottom: 10px;
        }

        .product-image-wrap img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .product-name {
            font-weight: 600;
            margin-bottom: 4px;
            color: #1f2937;
            font-size: 14px;
            line-height: 1.35;
        }

        .product-price {
            color: #15803d;
            font-weight: 700;
            margin-bottom: 4px;
            font-size: 14px;
        }

        .product-stock {
            font-size: 12px;
            color: #6b7280;
            margin-top: auto;
        }

        .cart-items {
            flex: 1;
            overflow-y: auto;
            margin-bottom: 16px;
            max-height: calc(100vh - 510px);
            padding-right: 4px;
        }

        .cart-item {
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 12px;
            margin-bottom: 10px;
        }

        .item-header-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 8px;
        }

        .item-name {
            font-weight: 600;
            font-size: 14px;
            color: #1f2937;
            margin-bottom: 4px;
        }

        .item-details {
            display: flex;
            flex-direction: column;
            gap: 3px;
            font-size: 12px;
            color: #6b7280;
        }

        .item-price-row {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .item-diskon-badge {
            background: #fee2e2;
            color: #b91c1c;
            padding: 2px 7px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 600;
        }

        .item-subtotal {
            font-weight: 700;
            color: #15803d;
            font-size: 13px;
            margin-top: 4px;
        }

        .item-controls {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            align-items: center;
            justify-content: space-between;
        }

        .quantity-control {
            display: flex;
            align-items: center;
            gap: 4px;
            background: white;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            padding: 2px;
        }

        .quantity-control button {
            width: 26px;
            height: 26px;
            border: none;
            background: #f3f4f6;
            cursor: pointer;
            border-radius: 4px;
            font-weight: bold;
            color: #1f2937;
        }

        .quantity-control input {
            width: 42px;
            text-align: center;
            border: none;
            font-size: 13px;
            font-weight: 600;
        }

        .diskon-input-group {
            display: flex;
            align-items: center;
            gap: 4px;
            background: white;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            padding: 3px 6px;
            font-size: 11px;
            color: #6b7280;
        }

        .diskon-input-group input {
            width: 68px;
            border: none;
            font-size: 12px;
            text-align: right;
        }

        .btn-remove {
            padding: 5px 10px;
            background: #dc2626;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 11px;
            font-weight: 600;
        }

        .empty-cart {
            text-align: center;
            padding: 32px 16px;
            color: #6b7280;
        }

        .cart-summary {
            border-top: 2px solid #e5e7eb;
            padding-top: 14px;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .summary-row.total {
            font-weight: 700;
            font-size: 17px;
            color: #111827;
            border-top: 1px solid #e5e7eb;
            padding-top: 8px;
            margin-top: 8px;
        }

        .payment-section {
            margin-top: 14px;
        }

        .payment-section input,
        .payment-section select {
            width: 100%;
            padding: 10px 12px;
            border: 1.5px solid #d1d5db;
            border-radius: 8px;
            font-size: 14px;
            margin-bottom: 10px;
        }

        .payment-section .form-group label {
            display: block;
            margin-bottom: 4px;
            font-weight: 600;
            font-size: 13px;
            color: #374151;
        }

        .btn-process {
            width: 100%;
            padding: 13px;
            background: #16a34a;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.2s ease;
        }

        .btn-process:hover {
            background: #15803d;
        }

        .btn-process:disabled {
            background: #9ca3af;
            cursor: not-allowed;
        }

        @media (max-width: 960px) {
            .pos-container {
                grid-template-columns: 1fr;
                height: auto;
            }

            .product-section {
                max-height: none;
            }

            .cart-items {
                max-height: 320px;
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
                <h1>Point of Sale (POS)</h1>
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

                <div class="pos-container">
                    <div class="product-section">
                        <div class="search-box">
                            <input type="text" id="searchInput" placeholder="Cari nama atau kode barang..." onkeyup="searchProducts()">
                        </div>

                        <div id="productGrid" class="product-grid"></div>
                    </div>

                    <div class="cart-section">
                        <h3>Keranjang Belanja</h3>

                        <div class="cart-items" id="cartItems">
                            <p style="text-align: center; color: #6b7280; padding: 20px;">
                                Keranjang kosong
                            </p>
                        </div>

                        <div class="cart-summary">
                            <div class="summary-row">
                                <span>Subtotal:</span>
                                <span id="subtotal">Rp 0</span>
                            </div>
                            <div class="summary-row">
                                <span>Diskon:</span>
                                <span id="diskonDisplay">Rp 0</span>
                            </div>
                            <div class="summary-row">
                                <span>PPN (<?php echo $ppn_persen; ?>%):</span>
                                <span id="ppn">Rp 0</span>
                            </div>
                            <div class="summary-row total">
                                <span>Total:</span>
                                <span id="total">Rp 0</span>
                            </div>
                        </div>

                        <div class="payment-section">
                            <div class="form-group">
                                <label for="customer_id">Customer</label>
                                <select id="customer_id" name="customer_id">
                                    <option value="">Pilih customer</option>
                                    <?php while ($row = $customer_stmt->fetch(PDO::FETCH_ASSOC)): ?>
                                        <option value="<?php echo (int)$row['id']; ?>"><?php echo htmlspecialchars($row['nama_customer']); ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="diskonInput">Diskon (Rp)</label>
                                <input type="number" id="diskonInput" placeholder="Masukkan diskon" value="0" min="0" onkeyup="updateSummary()" onchange="updateSummary()">
                            </div>
                            <input type="number" id="paymentInput" placeholder="Jumlah Bayar" onkeyup="calculateChange()" onchange="calculateChange()">
                            <div class="summary-row">
                                <span>Kembalian:</span>
                                <span id="change">Rp 0</span>
                            </div>
                            <input type="text" id="note" placeholder="Catatan">
                            <button class="btn-process" id="processBtn" onclick="processTransaction()" disabled>
                                Proses Transaksi
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        const DEFAULT_WEB_IMAGE = 'https://images.unsplash.com/photo-1604719312566-8912e9227c6a?auto=format&fit=crop&w=600&q=80';
        let cart = [];
        let products = [];

        window.onload = function() {
            searchProducts();
        };

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text == null ? '' : String(text);
            return div.innerHTML;
        }

        function searchProducts() {
            const keyword = document.getElementById('searchInput').value;

            fetch(`penjualan.php?action=search_barang&keyword=${encodeURIComponent(keyword)}`)
                .then(response => response.json())
                .then(data => {
                    products = Array.isArray(data) ? data : [];
                    displayProducts(products);
                })
                .catch(error => console.error('Error:', error));
        }

        function displayProducts(productList) {
            const grid = document.getElementById('productGrid');
            grid.innerHTML = '';

            if (!productList.length) {
                grid.innerHTML = '<p style="grid-column: 1 / -1; text-align: center; color: #6b7280; padding: 20px;">Barang tidak ditemukan</p>';
                return;
            }

            productList.forEach(product => {
                const productCard = document.createElement('div');
                productCard.className = 'product-card';
                productCard.onclick = () => addToCart(product);

                const safeName = escapeHtml(product.nama_barang);
                const safeSatuan = escapeHtml(product.satuan || 'pcs');
                const imgUrl = escapeHtml(product.gambar_url || DEFAULT_WEB_IMAGE);
                const fallbackUrl = escapeHtml(product.fallback_url || DEFAULT_WEB_IMAGE);

                productCard.innerHTML = `
                    <div class="product-image-wrap">
                        <img src="${imgUrl}" alt="${safeName}" loading="lazy"
                             onerror="if(this.dataset.tried!=='1'){this.dataset.tried='1';this.src='${fallbackUrl}';}else{this.src='${DEFAULT_WEB_IMAGE}';}">
                    </div>
                    <div class="product-name">${safeName}</div>
                    <div class="product-price">${formatCurrency(product.harga_jual)}</div>
                    <div class="product-stock">Stok: ${escapeHtml(product.stok)} ${safeSatuan}</div>
                `;

                grid.appendChild(productCard);
            });
        }

        function addToCart(product) {
            if (product.stok <= 0) {
                alert('Stok barang habis!');
                return;
            }

            const existingItem = cart.find(item => item.id === product.id);

            if (existingItem) {
                if (existingItem.quantity < product.stok) {
                    existingItem.quantity++;
                } else {
                    alert('Stok tidak mencukupi!');
                    return;
                }
                if (existingItem.diskon === undefined || existingItem.diskon === 0) {
                    existingItem.diskon = parseFloat(product.diskon || 0);
                }
            } else {
                cart.push({
                    id: product.id,
                    kode_barang: product.kode_barang,
                    nama_barang: product.nama_barang,
                    price: parseFloat(product.harga_jual),
                    diskon: parseFloat(product.diskon || 0),
                    quantity: 1,
                    max_stock: product.stok
                });
            }

            updateCartDisplay();
        }

        function updateCartDisplay() {
            const cartItems = document.getElementById('cartItems');

            if (cart.length === 0) {
                cartItems.innerHTML = `
                    <div class="empty-cart">
                        <p style="font-size: 14px; margin: 0; font-weight: 600;">Keranjang kosong</p>
                        <p style="font-size: 12px; margin: 4px 0 0 0;">Klik produk di kiri untuk menambah ke keranjang</p>
                    </div>
                `;
                updateSummary();
                return;
            }

            cartItems.innerHTML = '';

            cart.forEach((item, index) => {
                const cartItem = document.createElement('div');
                cartItem.className = 'cart-item';

                const itemSubtotal = (item.price * item.quantity) - (item.diskon || 0);
                const itemTotalBeforeDiskon = item.price * item.quantity;

                cartItem.innerHTML = `
                    <div class="item-header-row">
                        <div class="item-info">
                            <div class="item-name">${escapeHtml(item.nama_barang)}</div>
                            <div class="item-details">
                                <div class="item-price-row">
                                    <span class="item-price">${formatCurrency(item.price)} × ${item.quantity}</span>
                                    ${item.diskon > 0 ? `<span class="item-diskon-badge">Diskon: ${formatCurrency(item.diskon)}</span>` : ''}
                                </div>
                                ${item.diskon > 0 ? `
                                    <div style="font-size: 11px; color: #9ca3af; text-decoration: line-through;">
                                        ${formatCurrency(itemTotalBeforeDiskon)}
                                    </div>
                                ` : ''}
                                <div class="item-subtotal">
                                    Subtotal: ${formatCurrency(Math.max(0, itemSubtotal))}
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="item-controls">
                        <div class="quantity-control">
                            <button type="button" onclick="updateQuantity(${index}, -1)" title="Kurangi">−</button>
                            <input type="number" value="${item.quantity}" min="1" max="${item.max_stock}"
                                   onchange="setQuantity(${index}, this.value)"
                                   onkeyup="setQuantity(${index}, this.value)">
                            <button type="button" onclick="updateQuantity(${index}, 1)" title="Tambah">+</button>
                        </div>
                        <div class="diskon-input-group">
                            <span>Diskon</span>
                            <input type="number" value="${item.diskon || 0}" min="0" step="100"
                                   placeholder="0"
                                   onchange="updateItemDiskon(${index}, this.value)"
                                   onkeyup="updateItemDiskon(${index}, this.value)">
                        </div>
                        <button type="button" onclick="removeFromCart(${index})" class="btn-remove" title="Hapus dari keranjang">
                            Hapus
                        </button>
                    </div>
                `;

                cartItems.appendChild(cartItem);
            });

            updateSummary();
        }

        function updateQuantity(index, change) {
            const item = cart[index];
            const newQuantity = item.quantity + change;

            if (newQuantity >= 1 && newQuantity <= item.max_stock) {
                item.quantity = newQuantity;
                updateCartDisplay();
            }
        }

        function setQuantity(index, value) {
            const item = cart[index];
            const newQuantity = parseInt(value, 10);

            if (!isNaN(newQuantity) && newQuantity >= 1 && newQuantity <= item.max_stock) {
                item.quantity = newQuantity;
                updateCartDisplay();
            }
        }

        function removeFromCart(index) {
            cart.splice(index, 1);
            updateCartDisplay();
        }

        function updateItemDiskon(index, diskonValue) {
            const item = cart[index];
            item.diskon = parseFloat(diskonValue) || 0;
            updateCartDisplay();
        }

        function updateSummary() {
            const subtotal = cart.reduce((sum, item) => {
                const itemSubtotal = (item.price * item.quantity) - (item.diskon || 0);
                return sum + Math.max(0, itemSubtotal);
            }, 0);

            const diskon = parseFloat(document.getElementById('diskonInput').value) || 0;
            const subtotalAfterDiskon = Math.max(0, subtotal - diskon);
            const ppnPersen = <?php echo $ppn_persen; ?>;
            const ppn = subtotalAfterDiskon * (ppnPersen / 100);
            const total = subtotalAfterDiskon + ppn;

            document.getElementById('subtotal').textContent = formatCurrency(subtotal);
            document.getElementById('diskonDisplay').textContent = formatCurrency(diskon);
            document.getElementById('ppn').textContent = formatCurrency(ppn);
            document.getElementById('total').textContent = formatCurrency(total);

            calculateChange();
        }

        function calculateChange() {
            const subtotal = cart.reduce((sum, item) => {
                const itemSubtotal = (item.price * item.quantity) - (item.diskon || 0);
                return sum + Math.max(0, itemSubtotal);
            }, 0);

            const diskon = parseFloat(document.getElementById('diskonInput').value) || 0;
            const subtotalAfterDiskon = Math.max(0, subtotal - diskon);
            const ppnPersen = <?php echo $ppn_persen; ?>;
            const totalWithPPN = subtotalAfterDiskon * (1 + (ppnPersen / 100));
            const payment = parseFloat(document.getElementById('paymentInput').value) || 0;
            const change = payment - totalWithPPN;

            document.getElementById('change').textContent = formatCurrency(Math.max(0, change));

            const processBtn = document.getElementById('processBtn');
            processBtn.disabled = cart.length === 0 || payment < totalWithPPN;
        }

        function processTransaction() {
            const subtotal = cart.reduce((sum, item) => {
                const itemSubtotal = (item.price * item.quantity) - (item.diskon || 0);
                return sum + Math.max(0, itemSubtotal);
            }, 0);

            const diskon = parseFloat(document.getElementById('diskonInput').value) || 0;
            const subtotalAfterDiskon = Math.max(0, subtotal - diskon);
            const ppnPersen = <?php echo $ppn_persen; ?>;
            const ppn = subtotalAfterDiskon * (ppnPersen / 100);
            const totalWithPPN = subtotalAfterDiskon + ppn;
            const payment = parseFloat(document.getElementById('paymentInput').value);
            const change = payment - totalWithPPN;
            const customerId = document.getElementById('customer_id').value;
            const note = document.getElementById('note').value;

            if (payment < totalWithPPN) {
                alert('Jumlah bayar kurang!');
                return;
            }

            cart.forEach(item => {
                item.subtotal = Math.max(0, (item.price * item.quantity) - (item.diskon || 0));
            });

            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="action" value="process_transaction">
                <input type="hidden" name="items" value='${JSON.stringify(cart)}'>
                <input type="hidden" name="customer_id" value="${escapeHtml(customerId)}">
                <input type="hidden" name="diskon" value="${diskon}">
                <input type="hidden" name="ppn" value="${ppn}">
                <input type="hidden" name="total_harga" value="${totalWithPPN}">
                <input type="hidden" name="total_bayar" value="${payment}">
                <input type="hidden" name="kembalian" value="${change}">
                <input type="hidden" name="note" value="${escapeHtml(note)}">
            `;

            document.body.appendChild(form);
            form.submit();
        }

        function formatCurrency(amount) {
            return 'Rp ' + new Intl.NumberFormat('id-ID').format(amount);
        }
    </script>
</body>
</html>