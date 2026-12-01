
<?php
require_once 'auth.php';
require_once 'connection.php';

if (($_SESSION['role'] ?? '') !== 'kasir') {
    header('Location: dashboard_owner.php');
    exit;
}

$id_user = (int) $_SESSION['id_user'];
$nama = $_SESSION['nama'] ?? 'Kasir';

function rupiahKasir($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

function eKasir($nilai) {
    return htmlspecialchars((string)$nilai, ENT_QUOTES, 'UTF-8');
}

// Ringkasan transaksi kasir
$stmt = mysqli_prepare(
    $conn,
    "SELECT COUNT(*) AS jumlah_transaksi,
            COALESCE(SUM(total), 0) AS pendapatan
     FROM transactions
     WHERE id_user = ?"
);
mysqli_stmt_bind_param($stmt, 'i', $id_user);
mysqli_stmt_execute($stmt);
$ringkasan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

// Informasi barang
$q_barang = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS jumlah_barang,
            COALESCE(SUM(stok), 0) AS total_stok
     FROM products"
);
$barang = mysqli_fetch_assoc($q_barang);

// Transaksi terbaru
$stmt = mysqli_prepare(
    $conn,
    "SELECT id_transaksi, tanggal, total
     FROM transactions
     WHERE id_user = ?
     ORDER BY tanggal DESC, id_transaksi DESC
     LIMIT 5"
);
mysqli_stmt_bind_param($stmt, 'i', $id_user);
mysqli_stmt_execute($stmt);
$transaksi_terbaru = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard Kasir - POS Kantin</title>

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

/* LAYOUT */
.layout {
    display: flex;
    min-height: 100vh;
}

/* SIDEBAR - ACUAN DASHBOARD OWNER */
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
    gap: 15px;
}

.topbar h2 {
    margin: 0;
    color: #304b3b;
    font-size: 14px;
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

/* WELCOME */
.welcome {
    position: relative;
    overflow: hidden;
    background: linear-gradient(110deg, #628b70, #3e6d56);
    color: white;
    padding: 28px 26px;
    border-radius: 17px;
    min-height: 143px;
    margin-bottom: 25px;
    box-shadow: 0 7px 18px #304b3b12;
}

.welcome h1 {
    margin: 0 0 9px;
    font-size: 21px;
    color: white;
}

.welcome p {
    margin: 5px 0;
    color: #f0f7ef;
    font-size: 10px;
    line-height: 1.6;
}

.welcome-tag {
    display: inline-block;
    margin-top: 11px;
    padding: 6px 11px;
    border-radius: 20px;
    background: #ffffff25;
    border: 1px solid #ffffff35;
    font-size: 9px;
    color: white;
}

.welcome-leaf {
    position: absolute;
    right: 35px;
    top: 22px;
    font-size: 65px;
    opacity: .8;
}

/* JUDUL BAGIAN */
.section-label {
    color: #89998c;
    font-size: 9px;
    font-weight: bold;
    letter-spacing: 1px;
    margin: 0 0 13px;
}

/* KARTU RINGKASAN */
.cards {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
    margin-bottom: 22px;
}

.card {
    background: white;
    padding: 17px;
    border-radius: 15px;
    border: 1px solid #e9eee6;
    box-shadow: 0 4px 13px #304b3b08;
    min-width: 0;
}

.card-icon {
    width: 36px;
    height: 36px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 11px;
    font-size: 19px;
    margin-bottom: 14px;
}

.icon-green {
    background: #e5f1e2;
}

.icon-pink {
    background: #fbe8ed;
}

.icon-yellow {
    background: #fff1d8;
}

.icon-blue {
    background: #e5edfc;
}

.card h3 {
    margin: 0;
    font-size: 10px;
    color: #829184;
    font-weight: normal;
}

.angka {
    font-size: 20px;
    font-weight: bold;
    margin: 9px 0 12px;
    color: #304b3b;
    overflow-wrap: anywhere;
}

.card small {
    color: #829184;
    font-size: 9px;
}

/* MENU KASIR */
.section-title {
    color: #89998c;
    font-size: 9px;
    font-weight: bold;
    letter-spacing: 1px;
    margin: 25px 0 13px;
}

.menu-cards {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px;
    margin-bottom: 22px;
}

.menu-card {
    background: white;
    padding: 20px;
    border-radius: 15px;
    border: 1px solid #e9eee6;
    text-decoration: none;
    color: #304b3b;
    box-shadow: 0 4px 13px #304b3b08;
    transition: .2s;
}

.menu-card:hover {
    transform: translateY(-3px);
}

.menu-card h3 {
    margin: 0 0 9px;
    color: #52785a;
    font-size: 13px;
}

.menu-card p {
    margin: 0;
    color: #829184;
    font-size: 10px;
    line-height: 1.7;
}

/* TABEL */
.panel {
    background: white;
    padding: 19px;
    border-radius: 15px;
    box-shadow: 0 4px 13px #304b3b08;
    border: 1px solid #e9eee6;
}

.panel h2 {
    margin: 0 0 17px;
    font-size: 14px;
    color: #304b3b;
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    min-width: 500px;
    border-collapse: collapse;
}

th, td {
    padding: 12px;
    text-align: left;
    border-bottom: 1px solid #edf1eb;
    font-size: 10px;
}

th {
    background: #f2f6ef;
    color: #526b56;
    font-weight: normal;
}

td {
    color: #59695c;
}

td a {
    color: #568765;
    font-weight: bold;
    text-decoration: none;
}

td a:hover {
    text-decoration: underline;
}

.kosong {
    text-align: center;
    color: #a0aaa0;
    padding: 25px;
}

/* RESPONSIVE */
@media (max-width: 1100px) {
    .cards {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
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

    .cards,
    .menu-cards {
        grid-template-columns: 1fr;
    }

    .welcome-leaf {
        right: 15px;
        font-size: 45px;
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

            <a href="dashboard_kasir.php" class="active">
                <span class="nav-icon">🏠</span>
                Dashboard
            </a>

            <a href="transaksi.php">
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

        <div class="topbar">
            <h2>Dashboard Kasir</h2>

            <div class="profile">
                👤 <?= eKasir($nama) ?>
            </div>
        </div>

        <div class="content">

            <section class="welcome">
                <h1>Halo, <?= eKasir($nama) ?>! 🌷</h1>

                <p>
                    Selamat datang kembali di POS Kantin.
                    Yuk, pantau aktivitas penjualanmu hari ini!
                </p>

                <div class="welcome-tag">
                    🛒 Panel Kasir
                </div>

                <div class="welcome-leaf">🌿</div>
            </section>

            <p class="section-label">RINGKASAN KASIR</p>

            <section class="cards">

                <div class="card">
                    <div class="card-icon icon-green">🧾</div>
                    <h3>Total Transaksi</h3>
                    <p class="angka">
                        <?= (int)$ringkasan['jumlah_transaksi'] ?>
                    </p>
                    <small>Transaksi akun ini</small>
                </div>

                <div class="card">
                    <div class="card-icon icon-pink">💰</div>
                    <h3>Total Penjualan</h3>
                    <p class="angka">
                        <?= rupiahKasir($ringkasan['pendapatan']) ?>
                    </p>
                    <small>Akumulasi penjualan</small>
                </div>

                <div class="card">
                    <div class="card-icon icon-yellow">📦</div>
                    <h3>Jenis Barang</h3>
                    <p class="angka">
                        <?= (int)$barang['jumlah_barang'] ?>
                    </p>
                    <small>Barang terdaftar</small>
                </div>

                <div class="card">
                    <div class="card-icon icon-blue">🛍️</div>
                    <h3>Total Stok Barang</h3>
                    <p class="angka">
                        <?= (int)$barang['total_stok'] ?>
                    </p>
                    <small>Jumlah seluruh stok</small>
                </div>

            </section>

            <p class="section-title">MENU KASIR</p>

            <section class="menu-cards">

                <a href="transaksi.php" class="menu-card">
                    <h3>🛒 Mulai Transaksi</h3>
                    <p>
                        Masuk ke halaman penjualan untuk melayani
                        pembelian pelanggan.
                    </p>
                </a>

                <a href="riwayat_transaksi.php" class="menu-card">
                    <h3>🧾 Riwayat Transaksi</h3>
                    <p>
                        Lihat dan periksa transaksi yang sudah
                        kamu lakukan.
                    </p>
                </a>

            </section>

            <section class="panel">

                <h2>Transaksi Terbaru 🧾</h2>

                <div class="table-wrap">

                    <table>
                        <thead>
                            <tr>
                                <th>ID Transaksi</th>
                                <th>Tanggal</th>
                                <th>Total Belanja</th>
                                <th>Detail</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php if (mysqli_num_rows($transaksi_terbaru) === 0): ?>

                            <tr>
                                <td colspan="4" class="kosong">
                                    Kamu belum memiliki transaksi.
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php while ($t = mysqli_fetch_assoc($transaksi_terbaru)): ?>

                            <tr>
                                <td>#<?= (int)$t['id_transaksi'] ?></td>

                                <td><?= eKasir($t['tanggal']) ?></td>

                                <td><?= rupiahKasir($t['total']) ?></td>

                                <td>
                                    <a href="riwayat_transaksi.php?detail=<?= (int)$t['id_transaksi'] ?>">
                                        Lihat Detail
                                    </a>
                                </td>
                            </tr>

                            <?php endwhile; ?>

                        <?php endif; ?>

                        </tbody>
                    </table>

                </div>

            </section>

        </div>

    </main>

</div>

</body>
</html>
