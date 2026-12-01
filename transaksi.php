<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'auth.php';
require_once 'connection.php';

// Khusus akun Kasir
if (($_SESSION['role'] ?? '') !== 'kasir') {
    header('Location: dashboard_owner.php');
    exit;
}

$error = '';
$sukses = isset($_GET['sukses'])
    ? 'Transaksi berhasil disimpan!'
    : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $daftar_id = $_POST['id_barang'] ?? [];
    $daftar_jumlah = $_POST['jumlah'] ?? [];
    $bayar = $_POST['bayar'] ?? '';

    $keranjang = [];
    $total = 0;
    $valid = true;

    if (
        !is_array($daftar_id) ||
        !is_array($daftar_jumlah) ||
        count($daftar_id) !== count($daftar_jumlah) ||
        count($daftar_id) === 0 ||
        !is_numeric($bayar) ||
        (float)$bayar < 0
    ) {
        $error = 'Periksa kembali barang dan pembayaran.';
        $valid = false;
    }

    if ($valid) {
        foreach ($daftar_id as $i => $id_barang) {
            $id_barang = filter_var($id_barang, FILTER_VALIDATE_INT);
            $jumlah = filter_var(
                $daftar_jumlah[$i],
                FILTER_VALIDATE_INT
            );

            if (
                !$id_barang || $id_barang < 1 ||
                !$jumlah || $jumlah < 1
            ) {
                $error = 'Pilih barang dan jumlah yang valid.';
                $valid = false;
                break;
            }

            if (!isset($keranjang[$id_barang])) {
                $keranjang[$id_barang] = 0;
            }

            $keranjang[$id_barang] += $jumlah;
        }
    }

    if ($valid) {
        mysqli_begin_transaction($conn);

        try {
            $detail = [];

            foreach ($keranjang as $id_barang => $jumlah) {
                $stmt = mysqli_prepare(
                    $conn,
                    "SELECT nama_barang, harga, stok, gambar
                     FROM products
                     WHERE id_barang = ?
                     FOR UPDATE"
                );

                mysqli_stmt_bind_param($stmt, "i", $id_barang);
                mysqli_stmt_execute($stmt);
                $hasil = mysqli_stmt_get_result($stmt);
                $produk = mysqli_fetch_assoc($hasil);
                mysqli_stmt_close($stmt);

                if (!$produk) {
                    throw new Exception('Barang tidak ditemukan.');
                }

                if ((int)$produk['stok'] < $jumlah) {
                    throw new Exception(
                        'Stok ' . $produk['nama_barang'] .
                        ' tidak mencukupi. Stok tersedia: ' .
                        $produk['stok']
                    );
                }

                $harga = (float)$produk['harga'];
                $subtotal = $harga * $jumlah;
                $total += $subtotal;

                $detail[] = [
                    'id_barang' => $id_barang,
                    'jumlah' => $jumlah,
                    'harga' => $harga,
                    'subtotal' => $subtotal
                ];
            }

            $uang_bayar = (float)$bayar;

            if ($uang_bayar < $total) {
                throw new Exception(
                    'Uang pembayaran kurang dari total belanja.'
                );
            }

            $diskon = 0;
            $kembalian = $uang_bayar - $total;
            $id_user = (int)$_SESSION['id_user'];

            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO transactions
                 (id_user, total, diskon, bayar, kembalian)
                 VALUES (?, ?, ?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "idddd",
                $id_user,
                $total,
                $diskon,
                $uang_bayar,
                $kembalian
            );

            mysqli_stmt_execute($stmt);
            $id_transaksi = mysqli_insert_id($conn);
            mysqli_stmt_close($stmt);

            foreach ($detail as $d) {
                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO transaction_details
                     (id_transaksi, id_barang, jumlah, harga, subtotal)
                     VALUES (?, ?, ?, ?, ?)"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    "iiidd",
                    $id_transaksi,
                    $d['id_barang'],
                    $d['jumlah'],
                    $d['harga'],
                    $d['subtotal']
                );

                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                $stmt = mysqli_prepare(
                    $conn,
                    "UPDATE products
                     SET stok = stok - ?
                     WHERE id_barang = ? AND stok >= ?"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    "iii",
                    $d['jumlah'],
                    $d['id_barang'],
                    $d['jumlah']
                );

                mysqli_stmt_execute($stmt);

                if (mysqli_stmt_affected_rows($stmt) !== 1) {
                    mysqli_stmt_close($stmt);
                    throw new Exception(
                        'Stok berubah. Silakan ulangi transaksi.'
                    );
                }

                mysqli_stmt_close($stmt);
            }

            mysqli_commit($conn);
            header('Location: transaksi.php?sukses=1');
            exit;

        } catch (Throwable $e) {
            mysqli_rollback($conn);
            $error = $e->getMessage();
        }
    }
}

// Data barang yang masih memiliki stok
$hasil_barang = mysqli_query(
    $conn,
    "SELECT id_barang, nama_barang, harga, stok, gambar
     FROM products
     WHERE stok > 0
     ORDER BY nama_barang"
);

$pilihan_barang = [];

while ($p = mysqli_fetch_assoc($hasil_barang)) {
    $pilihan_barang[] = $p;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mulai Transaksi | POS Kantin</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f5f7f2;
            color: #304b3b;
        }

        .layout {
            display: flex;
            min-height: 100vh;
        }

        /* SIDEBAR - MENGIKUTI DASHBOARD OWNER */
        .sidebar {
            width: 200px;
            min-height: 100vh;
            background: #304b3b;
            padding: 26px 14px;
            color: white;
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 9px;
            padding: 0 8px;
            margin-bottom: 36px;
        }

        .brand-icon {
            width: 34px;
            height: 34px;
            background: #e1efdf;
            color: #304b3b;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 19px;
            flex-shrink: 0;
        }

        .brand-name {
            font-size: 16px;
            font-weight: bold;
            white-space: nowrap;
            color: white;
        }

        .brand-name span {
            color: #b8d2b7;
        }

        .menu-title {
            color: #b8cbb9;
            font-size: 9px;
            font-weight: bold;
            letter-spacing: 1px;
            padding: 0 10px;
            margin-bottom: 12px;
        }

        .nav-menu {
            flex: 1;
        }

        .sidebar a {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 10px;
            margin-bottom: 7px;
            color: #f0f5ef;
            text-decoration: none;
            border-radius: 11px;
            font-size: 10px;
            font-weight: bold;
            transition: .2s;
        }

        .sidebar a:hover {
            background: #42634d;
            color: white;
        }

        .sidebar a.active {
            background: #e1efdf;
            color: #304b3b;
        }

        .nav-icon {
            width: 20px;
            font-size: 15px;
            text-align: center;
            flex-shrink: 0;
        }

        .sidebar-bottom {
            padding-top: 18px;
            border-top: 1px solid #ffffff20;
        }

        .sidebar .logout {
            margin-bottom: 0;
        }

        /* TOPBAR */
        .main-content {
            flex: 1;
            min-width: 0;
        }

        .topbar {
            height: 66px;
            background: white;
            padding: 0 28px;
            border-bottom: 1px solid #edf0e9;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .topbar-title {
            font-size: 14px;
            font-weight: bold;
            color: #304b3b;
        }

        .profile {
            background: #edf4e9;
            color: #304b3b;
            padding: 10px 15px;
            border-radius: 22px;
            font-size: 10px;
            font-weight: bold;
        }

        /* KONTEN */
        .content {
            padding: 27px 26px;
            max-width: 1500px;
            margin: auto;
        }

        h1 {
            font-size: 23px;
            margin: 0 0 8px;
            color: #304b3b;
        }

        .subtitle {
            font-size: 12px;
            color: #89958b;
            margin: 0 0 24px;
        }

        .panel {
            background: white;
            padding: 24px;
            border-radius: 15px;
            border: 1px solid #e8eee5;
            box-shadow: 0 4px 14px #304b3b0b;
        }

        .panel h2 {
            font-size: 16px;
            margin: 0 0 20px;
            color: #304b3b;
        }

        /* FORM */
        .item {
            display: grid;
            grid-template-columns: minmax(0, 2fr) minmax(90px, 1fr) auto;
            gap: 14px;
            align-items: end;
            padding: 16px;
            margin-bottom: 14px;
            border: 1px solid #e8eee5;
            border-radius: 12px;
            background: #fafbf8;
        }

        label {
            display: block;
            font-size: 12px;
            font-weight: bold;
            color: #526456;
        }

        input, select {
            width: 100%;
            padding: 11px 12px;
            margin-top: 8px;
            border: 1px solid #dce5d9;
            border-radius: 9px;
            font-size: 13px;
            background: white;
            color: #304b3b;
        }

        input:focus, select:focus {
            outline: none;
            border-color: #789b7b;
        }

        button {
            cursor: pointer;
            border: none;
            border-radius: 9px;
            padding: 12px 16px;
            font-size: 12px;
            font-weight: bold;
        }

        .primary {
            width: 100%;
            background: #52785a;
            color: white;
            margin-top: 16px;
        }

        .primary:hover {
            background: #3e6247;
        }

        .secondary {
            width: 100%;
            background: #e8f0e5;
            color: #42634d;
        }

        .secondary:hover {
            background: #dce9d8;
        }

        .remove {
            background: #fbe8e7;
            color: #a64f4b;
        }

        .total {
            font-size: 18px;
            font-weight: bold;
            color: #42634d;
            margin: 22px 0;
            padding: 17px;
            background: #edf5e9;
            border-radius: 11px;
        }

        .success {
            color: #42634d;
            background: #edf6eb;
            padding: 16px;
            border-radius: 11px;
            margin-bottom: 18px;
            font-size: 13px;
        }

        .success h3 {
            margin-top: 0;
        }

        .success a {
            display: inline-block;
            margin: 8px 12px 0 0;
            color: #42634d;
            font-weight: bold;
            text-decoration: none;
        }

        .error {
            color: #a64f4b;
            background: #fff0ef;
            padding: 12px;
            border-radius: 10px;
            font-size: 13px;
        }

        .item img {
            margin-top: 10px;
            border: 1px solid #e8eee5;
        }

        @media (max-width: 750px) {
            .layout {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
                min-height: auto;
            }

            .nav-menu {
                display: flex;
                flex-wrap: wrap;
            }

            .main-content {
                width: 100%;
            }

            .item {
                grid-template-columns: 1fr 90px;
            }

            .remove {
                grid-column: 1 / -1;
            }
        }
    </style>
</head>

<body>

<div class="layout">

    <aside class="sidebar">

        <div class="brand">
            <div class="brand-icon">🛒</div>
            <div class="brand-name">POS <span>KANTIN.</span></div>
        </div>

        <div class="menu-title">MENU UTAMA</div>

        <nav class="nav-menu">

            <a href="dashboard_kasir.php">
                <span class="nav-icon">🏠</span>
                Dashboard
            </a>

            <a href="transaksi.php" class="active">
                <span class="nav-icon">🛒</span>
                Mulai Transaksi
            </a>

            <a href="riwayat_transaksi.php">
                <span class="nav-icon">🧾</span>
                Riwayat Transaksi
            </a>

        </nav>

        <div class="sidebar-bottom">
            <a href="logout.php" class="logout">
                <span class="nav-icon">↪</span>
                Keluar
            </a>
        </div>

    </aside>

    <main class="main-content">

        <header class="topbar">
            <div class="topbar-title">Mulai Transaksi</div>

            <div class="profile">
                👤 Kasir
            </div>
        </header>

        <div class="content">

            <h1>Transaksi Kasir 🛒</h1>

            <p class="subtitle">
                Pilih barang dan masukkan jumlah pembelian.
            </p>

            <section class="panel">

                <?php if ($error !== ''): ?>
                    <p class="error">
                        <?= htmlspecialchars($error) ?>
                    </p>
                <?php endif; ?>

                <?php if ($sukses !== ''): ?>
                    <div class="success">
                        <h3>Transaksi Berhasil!</h3>
                        <p>Data pembelian sudah tersimpan.</p>
                        <a href="transaksi.php">+ Transaksi Baru</a>
                        <a href="dashboard_kasir.php">Kembali ke Dashboard</a>
                    </div>
                <?php endif; ?>

                <?php if (count($pilihan_barang) === 0): ?>

                    <p>
                        Belum ada barang yang memiliki stok.
                        Silakan hubungi Owner untuk menambahkan barang.
                    </p>

                <?php else: ?>

                    <form method="POST" id="formTransaksi">

                        <h2>Daftar Belanja</h2>

                        <div id="daftarBarang"></div>

                        <button
                            type="button"
                            class="secondary"
                            id="tambahBaris"
                        >
                            + Tambah Barang
                        </button>

                        <p class="total">
                            Total: <span id="totalTampil">Rp 0</span>
                        </p>

                        <label for="bayar">Uang Pembayaran (Rp)</label>

                        <input
                            type="number"
                            id="bayar"
                            name="bayar"
                            min="0"
                            step="0.01"
                            required
                            placeholder="Contoh: 20000"
                        >

                        <p>
                            Kembalian:
                            <strong id="kembalian">Rp 0</strong>
                        </p>

                        <button type="submit" class="primary">
                            Proses Transaksi
                        </button>

                    </form>

                <?php endif; ?>

            </section>

        </div>

    </main>

</div>

<script>
const produk = <?= json_encode(
    $pilihan_barang,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
) ?>;

const daftar = document.getElementById('daftarBarang');
const bayarInput = document.getElementById('bayar');
const tombolTambah = document.getElementById('tambahBaris');
const formTransaksi = document.getElementById('formTransaksi');

function rupiah(angka) {
    return 'Rp ' + Number(angka).toLocaleString('id-ID', {
        maximumFractionDigits: 0
    });
}

function tambahBaris() {
    const baris = document.createElement('div');
    baris.className = 'item';

    const labelBarang = document.createElement('label');
    labelBarang.textContent = 'Barang';

    const pilih = document.createElement('select');
    pilih.name = 'id_barang[]';
    pilih.required = true;

    const kosong = document.createElement('option');
    kosong.value = '';
    kosong.textContent = '-- Pilih Barang --';
    pilih.appendChild(kosong);

    produk.forEach(p => {
        const opsi = document.createElement('option');
        opsi.value = p.id_barang;
        opsi.textContent = p.nama_barang + ' — ' +
            rupiah(p.harga) + ' (stok ' + p.stok + ')';
        opsi.dataset.harga = p.harga;
        opsi.dataset.gambar = p.gambar || '';
        pilih.appendChild(opsi);
    });

    labelBarang.appendChild(pilih);

    const foto = document.createElement('img');
    foto.width = 80;
    foto.height = 80;
    foto.style.objectFit = 'cover';
    foto.style.borderRadius = '8px';
    foto.style.display = 'none';
    labelBarang.appendChild(foto);

    const labelJumlah = document.createElement('label');
    labelJumlah.textContent = 'Jumlah';

    const jumlah = document.createElement('input');
    jumlah.type = 'number';
    jumlah.name = 'jumlah[]';
    jumlah.min = '1';
    jumlah.step = '1';
    jumlah.value = '1';
    jumlah.required = true;
    labelJumlah.appendChild(jumlah);

    const hapus = document.createElement('button');
    hapus.type = 'button';
    hapus.className = 'remove';
    hapus.textContent = 'Hapus';

    hapus.addEventListener('click', () => {
        baris.remove();
        hitungTotal();
    });

    baris.append(labelBarang, labelJumlah, hapus);
    daftar.appendChild(baris);

    pilih.addEventListener('change', () => {
        const gambar = pilih.selectedOptions[0]?.dataset.gambar;

        if (gambar) {
            foto.src = 'uploads/' + gambar;
            foto.style.display = 'block';
        } else {
            foto.style.display = 'none';
            foto.removeAttribute('src');
        }

        hitungTotal();
    });

    jumlah.addEventListener('input', hitungTotal);
}

function hitungTotal() {
    let total = 0;

    daftar.querySelectorAll('.item').forEach(baris => {
        const pilih = baris.querySelector('select');
        const jumlah = Number(baris.querySelector('input').value);
        const harga = Number(
            pilih.selectedOptions[0]?.dataset.harga || 0
        );

        if (jumlah > 0) {
            total += harga * jumlah;
        }
    });

    document.getElementById('totalTampil').textContent =
        rupiah(total);

    const uang = Number(bayarInput.value) || 0;

    document.getElementById('kembalian').textContent =
        rupiah(Math.max(0, uang - total));
}

if (tombolTambah && formTransaksi && daftar && bayarInput) {
    tombolTambah.addEventListener('click', tambahBaris);
    bayarInput.addEventListener('input', hitungTotal);

    formTransaksi.addEventListener('submit', event => {
        if (daftar.querySelectorAll('.item').length === 0) {
            event.preventDefault();
            alert('Tambahkan minimal satu barang.');
        }
    });

    tambahBaris();
}
</script>

</body>
</html>