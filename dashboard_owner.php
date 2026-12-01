
<?php
require_once 'auth.php';
require_once 'connection.php';

if (($_SESSION['role'] ?? '') !== 'owner_manager') {
    header('Location: dashboard_kasir.php');
    exit;
}

$q_barang = mysqli_query($conn, "SELECT COUNT(*) AS total FROM products");
$q_kategori = mysqli_query($conn, "SELECT COUNT(*) AS total FROM categories");
$q_transaksi = mysqli_query($conn, "SELECT COUNT(*) AS total FROM transactions");
$q_pendapatan = mysqli_query($conn, "SELECT COALESCE(SUM(total), 0) AS total FROM transactions");

$total_barang = (int) mysqli_fetch_assoc($q_barang)['total'];
$total_kategori = (int) mysqli_fetch_assoc($q_kategori)['total'];
$total_transaksi = (int) mysqli_fetch_assoc($q_transaksi)['total'];
$total_pendapatan = (float) mysqli_fetch_assoc($q_pendapatan)['total'];

$q_stok_menipis = mysqli_query($conn, "
    SELECT nama_barang, stok
    FROM products
    WHERE stok <= 5
    ORDER BY stok ASC
");

$q_terbaru = mysqli_query(
    $conn,
    "SELECT t.id_transaksi, t.tanggal, t.total, u.nama AS nama_kasir
     FROM transactions t
     LEFT JOIN users u ON t.id_user = u.id_user
     ORDER BY t.tanggal DESC, t.id_transaksi DESC
     LIMIT 5"
);

function rupiah($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

function e($nilai) {
    return htmlspecialchars((string)$nilai, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard Owner | POS Kantin</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: 'Segoe UI', Arial, sans-serif;
    background: #f5f7f2;
    color: #35483b;
}

.layout {
    display: flex;
    min-height: 100vh;
}

/* SIDEBAR - DESAIN SAMA DENGAN DATA BARANG */
.sidebar {
    position: fixed;
    top: 0;
    left: 0;
    bottom: 0;
    width: 200px;
    min-width: 200px;
    height: 100vh;
    background: #304b3b;
    color: white;
    padding: 22px 14px;
    display: flex;
    flex-direction: column;
    overflow-y: auto;
    overflow-x: hidden;
    z-index: 1000;
}

.brand {
    display: flex;
    align-items: center;
    gap: 9px;
    padding: 5px 8px 28px;
    flex-shrink: 0;
}

.brand-icon {
    width: 34px;
    height: 34px;
    background: #e3f0df;
    color: #304b3b;
    border-radius: 11px;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 19px;
    flex-shrink: 0;
}

.brand-name {
    font-size: 16px;
    font-weight: 800;
    letter-spacing: .4px;
    white-space: nowrap;
}

.brand-name span {
    color: #b9d9b8;
}

.menu-title {
    color: #a9c0ac;
    font-size: 10px;
    font-weight: 800;
    margin: 8px 10px 12px;
    letter-spacing: 1.3px;
    flex-shrink: 0;
}

.nav-menu {
    flex: 1;
}

.nav-menu a {
    display: flex;
    align-items: center;
    gap: 10px;
    color: #e0eae0;
    text-decoration: none;
    padding: 11px 10px;
    margin-bottom: 5px;
    border-radius: 10px;
    font-size: 12px;
    font-weight: 600;
    white-space: nowrap;
    transition: background-color .2s, color .2s;
}

.nav-menu a:hover {
    background: #42634d;
    color: white;
}

.nav-menu a.active {
    background: #e1efdf;
    color: #304b3b;
    box-shadow: 0 5px 15px #172c1e30;
}

.nav-icon {
    width: 21px;
    min-width: 21px;
    text-align: center;
    font-size: 16px;
}

.sidebar-bottom {
    padding-top: 15px;
    border-top: 1px solid #ffffff20;
    flex-shrink: 0;
}

.sidebar-note {
    background: #ffffff12;
    padding: 11px;
    border-radius: 10px;
    color: #dce9dc;
    font-size: 10px;
    line-height: 1.6;
    margin-bottom: 12px;
}

.logout {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 7px;
    padding: 11px 8px;
    border: 1px solid #a5bda8;
    border-radius: 10px;
    color: white;
    text-decoration: none;
    font-size: 11px;
    font-weight: 600;
    transition: background-color .2s, border-color .2s;
}

.logout:hover {
    background: #b94d55;
    border-color: #b94d55;
}

/* KONTEN UTAMA */
.main-content {
    flex: 1;
    min-width: 0;
    margin-left: 200px;
}

.topbar {
    background: #ffffff;
    padding: 17px 30px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 1px solid #edf0e9;
    min-height: 81px;
}

.topbar h2 {
    margin: 0;
    font-size: 18px;
    color: #35483b;
}

.profile {
    display: flex;
    align-items: center;
    gap: 9px;
    background: #edf4e9;
    color: #42634d;
    padding: 8px 13px;
    border-radius: 30px;
    font-size: 12px;
    font-weight: 700;
}

.profile-icon {
    background: #d8e9d4;
    width: 26px;
    height: 26px;
    display: flex;
    justify-content: center;
    align-items: center;
    border-radius: 50%;
}

.content {
    padding: 30px;
    max-width: 1550px;
    margin: auto;
}

/* WELCOME */
.welcome {
    position: relative;
    overflow: hidden;
    background: linear-gradient(120deg, #638c70, #426c55);
    color: white;
    padding: 30px;
    border-radius: 20px;
    margin-bottom: 25px;
    box-shadow: 0 9px 25px #426c5520;
}

.welcome::after {
    content: "🌿";
    position: absolute;
    right: 45px;
    top: 20px;
    font-size: 90px;
    opacity: .2;
    transform: rotate(-15deg);
}

.welcome h1 {
    margin: 0 0 10px;
    font-size: 26px;
}

.welcome p {
    margin: 0;
    color: #e8f2e8;
    font-size: 13px;
    line-height: 1.7;
}

.welcome-tag {
    display: inline-block;
    margin-top: 17px;
    padding: 7px 13px;
    background: #ffffff25;
    border: 1px solid #ffffff35;
    border-radius: 20px;
    font-size: 11px;
}

/* RINGKASAN */
.section-label {
    color: #829084;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 1.2px;
    margin: 0 0 15px 3px;
}

.cards {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 17px;
    margin-bottom: 28px;
}

.card {
    background: white;
    padding: 20px;
    border: 1px solid #e9eee6;
    border-radius: 17px;
    box-shadow: 0 4px 15px #344b3510;
}

.card-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 17px;
}

.card-icon {
    width: 42px;
    height: 42px;
    display: flex;
    justify-content: center;
    align-items: center;
    border-radius: 13px;
    font-size: 20px;
}

.icon-green { background: #e7f2e5; }
.icon-pink { background: #fce9ed; }
.icon-yellow { background: #fff3d9; }
.icon-blue { background: #e7effb; }

.card h3 {
    color: #849084;
    font-size: 12px;
    font-weight: 600;
    margin: 0 0 9px;
}

.angka {
    font-size: 24px;
    font-weight: 800;
    color: #354e3b;
    margin: 0 0 13px;
    overflow-wrap: anywhere;
}

.card a {
    color: #648b70;
    font-size: 11px;
    text-decoration: none;
    font-weight: 750;
}

.card a:hover {
    text-decoration: underline;
}

.card-note {
    color: #a0aaa0;
    font-size: 11px;
}

/* PANEL */
.panel {
    background: white;
    padding: 22px;
    border-radius: 17px;
    border: 1px solid #e9eee6;
    box-shadow: 0 4px 15px #344b3510;
    margin-bottom: 22px;
}

.section-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    margin-bottom: 18px;
}

.section-heading h2 {
    font-size: 16px;
    margin: 0;
    color: #35483b;
}

.heading-note {
    color: #a0aaa0;
    font-size: 11px;
    margin-top: 5px;
}

.detail-link {
    color: #648b70;
    text-decoration: none;
    font-size: 12px;
    font-weight: 750;
    white-space: nowrap;
}

.detail-link:hover {
    text-decoration: underline;
}

/* TABEL */
.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 520px;
}

th, td {
    text-align: left;
    padding: 14px 12px;
    border-bottom: 1px solid #edf1ea;
    font-size: 12px;
}

th {
    background: #f5f8f2;
    color: #758477;
    font-size: 11px;
    font-weight: 750;
}

td {
    color: #536456;
}

tr:last-child td {
    border-bottom: none;
}

tr:hover td {
    background: #fbfcf9;
}

.status {
    display: inline-block;
    background: #fff0e9;
    color: #c66b43;
    padding: 6px 11px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 750;
}

.kosong {
    text-align: center;
    color: #9aa59a;
    padding: 28px;
}

/* RESPONSIVE */
@media (max-width: 1100px) {
    .cards {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 700px) {
    .layout {
        display: block;
    }

    .sidebar {
        position: relative;
        width: 100%;
        min-width: 0;
        height: auto;
        min-height: 0;
        padding: 17px;
    }

    .main-content {
        margin-left: 0;
    }

    .brand {
        padding: 4px 8px 18px;
    }

    .nav-menu {
        display: flex;
        flex-wrap: wrap;
        gap: 5px;
    }

    .nav-menu a {
        margin: 0;
        padding: 10px;
        font-size: 11px;
    }

    .menu-title {
        margin: 8px;
    }

    .sidebar-bottom {
        padding-top: 13px;
        margin-top: 13px;
    }

    .sidebar-note {
        display: none;
    }

    .topbar {
        padding: 16px;
    }

    .content {
        padding: 17px;
    }

    .welcome {
        padding: 25px;
    }

    .welcome h1 {
        font-size: 21px;
    }

    .welcome::after {
        right: 15px;
        font-size: 60px;
    }

    .card {
        padding: 16px;
    }

    .angka {
        font-size: 21px;
    }
}

@media (max-width: 380px) {
    .cards {
        grid-template-columns: 1fr;
    }

    .profile {
        font-size: 10px;
        padding: 8px;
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
            <a href="dashboard_owner.php" class="active">
                <span class="nav-icon">🏠</span> Dashboard
            </a>

            <a href="barang.php">
                <span class="nav-icon">📦</span> Data Barang
            </a>

            <a href="kategori.php">
                <span class="nav-icon">🗂️</span> Kategori
            </a>

            <a href="riwayat_transaksi.php">
                <span class="nav-icon">🧾</span> Riwayat Transaksi
            </a>

            <a href="laporan.php">
                <span class="nav-icon">📊</span> Laporan
            </a>

            <a href="pengguna.php">
                <span class="nav-icon">👥</span> Pengguna
            </a>
        </nav>

        <div class="sidebar-bottom">
            <div class="sidebar-note">
                🌱 Kelola kantin jadi lebih mudah dan teratur!
            </div>

            <a href="logout.php" class="logout">
                ↪ Keluar dari Akun
            </a>
        </div>

    </aside>

    <div class="main-content">

        <header class="topbar">
            <h2>Dashboard Owner</h2>

            <div class="profile">
                <span class="profile-icon">👤</span>
                <?= e($_SESSION['nama'] ?? 'Owner/Manager') ?>
            </div>
        </header>

        <main class="content">

            <section class="welcome">
                <h1>Halo, <?= e($_SESSION['nama'] ?? 'Owner/Manager') ?>! 🌷</h1>

                <p>
                    Selamat datang kembali di POS Kantin.
                    Yuk, pantau dan kelola aktivitas kantin hari ini!
                </p>

                <span class="welcome-tag">
                    ✨ Panel Owner / Manager
                </span>
            </section>

            <div class="section-label">RINGKASAN KANTIN</div>

            <section class="cards">

                <div class="card">
                    <div class="card-top">
                        <div class="card-icon icon-green">📦</div>
                    </div>
                    <h3>Total Barang</h3>
                    <p class="angka"><?= $total_barang ?></p>
                    <a href="barang.php">Kelola Barang →</a>
                </div>

                <div class="card">
                    <div class="card-top">
                        <div class="card-icon icon-pink">🗂️</div>
                    </div>
                    <h3>Total Kategori</h3>
                    <p class="angka"><?= $total_kategori ?></p>
                    <a href="kategori.php">Kelola Kategori →</a>
                </div>

                <div class="card">
                    <div class="card-top">
                        <div class="card-icon icon-yellow">🧾</div>
                    </div>
                    <h3>Total Transaksi</h3>
                    <p class="angka"><?= $total_transaksi ?></p>
                    <a href="riwayat_transaksi.php">Lihat Riwayat →</a>
                </div>

                <div class="card">
                    <div class="card-top">
                        <div class="card-icon icon-blue">💰</div>
                    </div>
                    <h3>Total Pendapatan</h3>
                    <p class="angka"><?= rupiah($total_pendapatan) ?></p>
                    <span class="card-note">Akumulasi seluruh transaksi</span>
                </div>

            </section>

            <section class="panel">

                <div class="section-heading">
                    <div>
                        <h2>⚠️ Peringatan Stok Menipis</h2>
                        <div class="heading-note">
                            Barang dengan jumlah stok 5 atau kurang
                        </div>
                    </div>

                    <a href="barang.php" class="detail-link">
                        Kelola Barang →
                    </a>
                </div>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Nama Barang</th>
                                <th>Sisa Stok</th>
                                <th>Status</th>
                            </tr>
                        </thead>

                        <tbody>
                        <?php if (mysqli_num_rows($q_stok_menipis) > 0): ?>
                            <?php while ($b = mysqli_fetch_assoc($q_stok_menipis)): ?>
                                <tr>
                                    <td><?= e($b['nama_barang']) ?></td>
                                    <td><?= (int)$b['stok'] ?></td>
                                    <td>
                                        <span class="status">Stok Menipis</span>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" class="kosong">
                                    🌿 Semua stok barang masih aman!
                                </td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            </section>

            <section class="panel">

                <div class="section-heading">
                    <div>
                        <h2>🧾 Transaksi Terbaru</h2>
                        <div class="heading-note">
                            Lima transaksi terakhir yang tercatat
                        </div>
                    </div>

                    <a href="riwayat_transaksi.php" class="detail-link">
                        Lihat Semua →
                    </a>
                </div>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>ID Transaksi</th>
                                <th>Tanggal</th>
                                <th>Kasir</th>
                                <th>Total</th>
                                <th>Detail</th>
                            </tr>
                        </thead>

                        <tbody>
                        <?php if (mysqli_num_rows($q_terbaru) === 0): ?>
                            <tr>
                                <td colspan="5" class="kosong">
                                    Belum ada transaksi.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php while ($t = mysqli_fetch_assoc($q_terbaru)): ?>
                                <tr>
                                    <td>#<?= (int)$t['id_transaksi'] ?></td>
                                    <td><?= e($t['tanggal']) ?></td>
                                    <td><?= e($t['nama_kasir'] ?? '-') ?></td>
                                    <td><?= rupiah($t['total']) ?></td>
                                    <td>
                                        <a class="detail-link"
                                           href="riwayat_transaksi.php?detail=<?= (int)$t['id_transaksi'] ?>">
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

        </main>
    </div>
</div>
</body>
</html>
