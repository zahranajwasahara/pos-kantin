
<?php
require_once 'auth.php';
require_once 'connection.php';

$role = $_SESSION['role'] ?? '';

if (!in_array($role, ['owner_manager', 'kasir'], true)) {
    header('Location: login.php');
    exit;
}

$nama = $_SESSION['nama'] ?? 'Pengguna';

function e($nilai) {
    return htmlspecialchars((string)$nilai, ENT_QUOTES, 'UTF-8');
}

function rupiah($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

/* DETAIL TRANSAKSI */
$detail_id = filter_input(INPUT_GET, 'detail', FILTER_VALIDATE_INT);
$transaksi_detail = null;
$daftar_detail = [];

if ($detail_id && $detail_id > 0) {
    $stmt = mysqli_prepare(
        $conn,
        "SELECT t.*, u.nama AS nama_kasir
         FROM transactions t
         LEFT JOIN users u ON t.id_user = u.id_user
         WHERE t.id_transaksi = ?"
    );

    mysqli_stmt_bind_param($stmt, 'i', $detail_id);
    mysqli_stmt_execute($stmt);
    $transaksi_detail = mysqli_fetch_assoc(
        mysqli_stmt_get_result($stmt)
    );
    mysqli_stmt_close($stmt);

    if ($transaksi_detail) {
        $stmt = mysqli_prepare(
            $conn,
            "SELECT p.nama_barang, td.jumlah, td.harga, td.subtotal
             FROM transaction_details td
             LEFT JOIN products p ON td.id_barang = p.id_barang
             WHERE td.id_transaksi = ?
             ORDER BY td.id_detail ASC"
        );

        mysqli_stmt_bind_param($stmt, 'i', $detail_id);
        mysqli_stmt_execute($stmt);
        $hasil_detail = mysqli_stmt_get_result($stmt);

        while ($baris = mysqli_fetch_assoc($hasil_detail)) {
            $daftar_detail[] = $baris;
        }

        mysqli_stmt_close($stmt);
    }
}

/* DAFTAR RIWAYAT TRANSAKSI */
$hasil_transaksi = mysqli_query(
    $conn,
    "SELECT t.id_transaksi, t.tanggal, t.total,
            t.diskon, t.bayar, t.kembalian,
            u.nama AS nama_kasir
     FROM transactions t
     LEFT JOIN users u ON t.id_user = u.id_user
     ORDER BY t.tanggal DESC, t.id_transaksi DESC"
);

if (!$hasil_transaksi) {
    die('Gagal mengambil riwayat transaksi.');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Riwayat Transaksi - POS Kantin</title>

<style>
* {
    box-sizing: border-box;
}

html {
    scroll-behavior: smooth;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f5f7f2;
    color: #304b3b;
}

/* SIDEBAR - TETAP DI KIRI */
.sidebar {
    position: fixed !important;
    top: 0 !important;
    left: 0 !important;
    bottom: 0 !important;
    width: 200px !important;
    height: 100vh !important;
    min-height: 100vh !important;
    background: #304b3b;
    padding: 26px 14px 22px;
    color: white;
    display: flex;
    flex-direction: column;
    flex-shrink: 0;
    z-index: 1000;
    overflow: hidden;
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
    transition: background .2s, color .2s;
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

/* BAGIAN BAWAH SIDEBAR */
.sidebar-bottom {
    padding-top: 15px;
    border-top: 1px solid #ffffff20;
}

.sidebar-note {
    background: #3d5b49;
    color: #eaf2e8;
    padding: 12px 10px;
    border-radius: 11px;
    font-size: 9px;
    line-height: 1.6;
    margin-bottom: 12px;
}

.sidebar .logout {
    justify-content: center;
    border: 1px solid #b8cbb9;
    border-radius: 11px;
    padding: 12px 8px;
    margin-bottom: 0;
    font-size: 10px;
}

.sidebar .logout:hover {
    background: #42634d;
}

/* KONTEN UTAMA */
.main-content {
    margin-left: 200px !important;
    min-height: 100vh;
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

.topbar-title {
    font-size: 16px;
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

.content {
    padding: 32px 30px;
    max-width: 1500px;
    margin: auto;
}

/* JUDUL HALAMAN */
.page-header {
    margin-bottom: 24px;
}

.page-header h1 {
    margin: 0 0 8px;
    font-size: 24px;
    color: #304b3b;
}

.page-header p {
    color: #829084;
    margin: 0;
    font-size: 13px;
}

/* PANEL */
.panel {
    background: white;
    padding: 25px;
    border-radius: 18px;
    margin-bottom: 24px;
    border: 1px solid #e9eee6;
    box-shadow: 0 4px 13px #304b3b08;
}

.panel h2 {
    margin: 0 0 20px;
    font-size: 16px;
    color: #304b3b;
}

/* TABEL */
.table-wrap {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 700px;
}

th, td {
    padding: 14px 12px;
    text-align: left;
    border-bottom: 1px solid #edf1eb;
    font-size: 12px;
}

th {
    background: #f2f6ef;
    color: #526b56;
    font-weight: bold;
}

td {
    color: #59695c;
}

.btn {
    display: inline-block;
    padding: 9px 15px;
    background: #628b6b;
    color: white;
    text-decoration: none;
    border-radius: 9px;
    font-size: 11px;
    font-weight: bold;
    transition: background .2s;
}

.btn:hover {
    background: #3e6247;
}

.empty {
    text-align: center;
    color: #a0aaa0;
    padding: 25px;
}

/* DETAIL TRANSAKSI */
.back {
    display: inline-block;
    margin-bottom: 20px;
    color: #52785a;
    text-decoration: none;
    font-size: 12px;
    font-weight: bold;
}

.back:hover {
    color: #304b3b;
}

.info {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px;
}

.info div {
    background: #f5f8f2;
    padding: 17px;
    border-radius: 11px;
    border: 1px solid #e9eee6;
}

.info span {
    display: block;
    color: #829084;
    font-size: 11px;
    margin-bottom: 8px;
}

.info strong {
    color: #35483b;
    font-size: 13px;
}

.total {
    color: #304b3b;
    font-weight: bold;
    font-size: 16px;
    margin-top: 20px;
    padding: 17px;
    background: #edf5e9;
    border-radius: 11px;
}

/* RESPONSIVE */
@media (max-width: 750px) {
    .sidebar {
        position: fixed !important;
        top: 0 !important;
        left: 0 !important;
        bottom: 0 !important;
        width: 200px !important;
        height: 100vh !important;
    }

    .main-content {
        margin-left: 200px !important;
        width: auto;
    }

    .content {
        padding: 22px 15px;
    }

    .info {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 420px) {
    .topbar {
        height: auto;
        min-height: 66px;
        align-items: flex-start;
        flex-direction: column;
        padding: 15px 20px;
    }
}
</style>
</head>

<body>

<!-- SIDEBAR -->
<aside class="sidebar">

    <div class="brand">
        <div class="brand-icon">🛒</div>
        <div class="brand-name">POS <span>KANTIN.</span></div>
    </div>

    <div class="menu-title">MENU UTAMA</div>

    <nav class="nav-menu">

        <?php if ($role === 'kasir'): ?>

            <a href="dashboard_kasir.php">
                <span class="nav-icon">🏠</span>
                Dashboard
            </a>

            <a href="transaksi.php">
                <span class="nav-icon">🛒</span>
                Mulai Transaksi
            </a>

            <a href="riwayat_transaksi.php" class="active">
                <span class="nav-icon">🧾</span>
                Riwayat Transaksi
            </a>

        <?php else: ?>

            <a href="dashboard_owner.php">
                <span class="nav-icon">🏠</span>
                Dashboard
            </a>

            <a href="barang.php">
                <span class="nav-icon">📦</span>
                Data Barang
            </a>

            <a href="kategori.php">
                <span class="nav-icon">📁</span>
                Kategori
            </a>

            <a href="riwayat_transaksi.php" class="active">
                <span class="nav-icon">🧾</span>
                Riwayat Transaksi
            </a>

            <a href="laporan.php">
                <span class="nav-icon">📊</span>
                Laporan
            </a>

            <a href="pengguna.php">
                <span class="nav-icon">👥</span>
                Pengguna
            </a>

        <?php endif; ?>

    </nav>

    <div class="sidebar-bottom">

        <div class="sidebar-note">
            💡 Kelola kantin jadi lebih mudah dan teratur!
        </div>

        <a href="logout.php" class="logout">
            ↪ Keluar dari Akun
        </a>

    </div>

</aside>

<!-- KONTEN -->
<main class="main-content">

    <div class="topbar">
        <div class="topbar-title">Riwayat Transaksi</div>

        <div class="profile">
            👤 <?= $role === 'kasir' ? 'Kasir: ' : 'Owner: ' ?>
            <?= e($nama) ?>
        </div>
    </div>

    <div class="content">

        <?php if ($detail_id): ?>

            <a class="back" href="riwayat_transaksi.php">
                &larr; Kembali ke Riwayat
            </a>

            <div class="page-header">
                <h1>Detail Transaksi 🧾</h1>
                <p>Informasi lengkap pembelian yang tersimpan.</p>
            </div>

            <?php if (!$transaksi_detail): ?>

                <section class="panel">
                    <p>Transaksi tidak ditemukan.</p>
                    <a class="btn" href="riwayat_transaksi.php">
                        Kembali ke Riwayat
                    </a>
                </section>

            <?php else: ?>

                <section class="panel">
                    <h2>
                        Transaksi #<?= e($transaksi_detail['id_transaksi']) ?>
                    </h2>

                    <div class="info">
                        <div>
                            <span>Tanggal Transaksi</span>
                            <strong><?= e($transaksi_detail['tanggal']) ?></strong>
                        </div>

                        <div>
                            <span>Nama Kasir</span>
                            <strong><?= e($transaksi_detail['nama_kasir'] ?? '-') ?></strong>
                        </div>

                        <div>
                            <span>Total Belanja</span>
                            <strong><?= rupiah($transaksi_detail['total']) ?></strong>
                        </div>

                        <div>
                            <span>Diskon</span>
                            <strong><?= rupiah($transaksi_detail['diskon']) ?></strong>
                        </div>

                        <div>
                            <span>Uang Bayar</span>
                            <strong><?= rupiah($transaksi_detail['bayar']) ?></strong>
                        </div>

                        <div>
                            <span>Kembalian</span>
                            <strong><?= rupiah($transaksi_detail['kembalian']) ?></strong>
                        </div>
                    </div>
                </section>

                <section class="panel">
                    <h2>Barang yang Dibeli</h2>

                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>No.</th>
                                    <th>Nama Barang</th>
                                    <th>Harga</th>
                                    <th>Jumlah</th>
                                    <th>Subtotal</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php if (count($daftar_detail) === 0): ?>

                                    <tr>
                                        <td colspan="5" class="empty">
                                            Detail barang tidak ditemukan.
                                        </td>
                                    </tr>

                                <?php else: ?>

                                    <?php foreach ($daftar_detail as $i => $d): ?>
                                        <tr>
                                            <td><?= $i + 1 ?></td>
                                            <td><?= e($d['nama_barang'] ?? 'Barang dihapus') ?></td>
                                            <td><?= rupiah($d['harga']) ?></td>
                                            <td><?= e($d['jumlah']) ?></td>
                                            <td><?= rupiah($d['subtotal']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>

                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <p class="total">
                        Total: <?= rupiah($transaksi_detail['total']) ?>
                    </p>

                    <a class="btn" href="riwayat_transaksi.php">
                        Kembali ke Riwayat
                    </a>
                </section>

            <?php endif; ?>

        <?php else: ?>

            <div class="page-header">
                <h1>Riwayat Transaksi 🧾</h1>
                <p>
                    Daftar pembelian yang telah tersimpan di sistem POS Kantin.
                </p>
            </div>

            <section class="panel">

                <h2>Daftar Transaksi</h2>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Tanggal</th>
                                <th>Kasir</th>
                                <th>Total</th>
                                <th>Bayar</th>
                                <th>Kembalian</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php if (mysqli_num_rows($hasil_transaksi) === 0): ?>

                                <tr>
                                    <td colspan="7" class="empty">
                                        Belum ada transaksi.
                                    </td>
                                </tr>

                            <?php else: ?>

                                <?php while ($t = mysqli_fetch_assoc($hasil_transaksi)): ?>
                                    <tr>
                                        <td>#<?= e($t['id_transaksi']) ?></td>
                                        <td><?= e($t['tanggal']) ?></td>
                                        <td><?= e($t['nama_kasir'] ?? '-') ?></td>
                                        <td><?= rupiah($t['total']) ?></td>
                                        <td><?= rupiah($t['bayar']) ?></td>
                                        <td><?= rupiah($t['kembalian']) ?></td>
                                        <td>
                                            <a class="btn"
                                               href="riwayat_transaksi.php?detail=<?= (int)$t['id_transaksi'] ?>">
                                                Detail
                                            </a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>

                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            </section>

        <?php endif; ?>

    </div>

</main>

</body>
</html>
