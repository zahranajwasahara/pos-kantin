
<?php
require_once 'auth.php';
require_once 'connection.php';

if (($_SESSION['role'] ?? '') !== 'owner_manager') {
    header("Location: dashboard_kasir.php");
    exit;
}

function rupiahLaporan($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

function eLaporan($nilai) {
    return htmlspecialchars((string)$nilai, ENT_QUOTES, 'UTF-8');
}

$tanggal_awal = $_GET['awal'] ?? date('Y-m-01');
$tanggal_akhir = $_GET['akhir'] ?? date('Y-m-d');

if (
    !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal_awal) ||
    !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal_akhir) ||
    $tanggal_awal > $tanggal_akhir ||
    !checkdate(
        (int)substr($tanggal_awal, 5, 2),
        (int)substr($tanggal_awal, 8, 2),
        (int)substr($tanggal_awal, 0, 4)
    ) ||
    !checkdate(
        (int)substr($tanggal_akhir, 5, 2),
        (int)substr($tanggal_akhir, 8, 2),
        (int)substr($tanggal_akhir, 0, 4)
    )
) {
    $tanggal_awal = date('Y-m-01');
    $tanggal_akhir = date('Y-m-d');
}

$stmt = mysqli_prepare($conn, "
    SELECT
        COUNT(*) AS jumlah_transaksi,
        COALESCE(SUM(total), 0) AS total_pendapatan
    FROM transactions
    WHERE tanggal >= ?
      AND tanggal < DATE_ADD(?, INTERVAL 1 DAY)
");

mysqli_stmt_bind_param($stmt, "ss", $tanggal_awal, $tanggal_akhir);
mysqli_stmt_execute($stmt);
$ringkasan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

$stmt = mysqli_prepare($conn, "
    SELECT t.id_transaksi, t.tanggal, t.total,
           t.diskon, t.bayar, t.kembalian, u.nama
    FROM transactions t
    LEFT JOIN users u ON t.id_user = u.id_user
    WHERE t.tanggal >= ?
      AND t.tanggal < DATE_ADD(?, INTERVAL 1 DAY)
    ORDER BY t.tanggal DESC
");

mysqli_stmt_bind_param($stmt, "ss", $tanggal_awal, $tanggal_akhir);
mysqli_stmt_execute($stmt);
$transaksi = mysqli_stmt_get_result($stmt);
mysqli_stmt_close($stmt);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Laporan Penjualan | POS Kantin</title>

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

/* SIDEBAR OWNER */
.sidebar {
    width: 200px;
    min-width: 200px;
    background: #304b3b;
    color: white;
    padding: 22px 14px;
    display: flex;
    flex-direction: column;
}

.brand {
    display: flex;
    align-items: center;
    gap: 11px;
    padding: 5px 8px 28px;
}

.brand-icon {
    width: 36px;
    height: 36px;
    background: #e3f0df;
    color: #304b3b;
    border-radius: 12px;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 20px;
    flex-shrink: 0;
}

.brand-name {
    font-size: 17px;
    font-weight: 800;
    letter-spacing: .4px;
}

.brand-name span {
    color: #b9d9b8;
}

.menu-title {
    color: #a9c0ac;
    font-size: 10px;
    font-weight: 800;
    margin: 8px 10px 13px;
    letter-spacing: 1.3px;
}

.nav-menu {
    flex: 1;
}

.nav-menu a {
    display: flex;
    align-items: center;
    gap: 11px;
    color: #e0eae0;
    text-decoration: none;
    padding: 12px 11px;
    margin-bottom: 6px;
    border-radius: 11px;
    font-size: 12px;
    font-weight: 600;
    transition: .2s;
}

.nav-menu a:hover {
    background: #42634d;
    color: white;
    transform: translateX(3px);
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
    padding-top: 17px;
    border-top: 1px solid #ffffff20;
}

.sidebar-note {
    background: #ffffff12;
    padding: 11px;
    border-radius: 11px;
    color: #dce9dc;
    font-size: 10px;
    line-height: 1.6;
    margin-bottom: 13px;
}

.logout {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 8px;
    padding: 11px;
    border: 1px solid #a5bda8;
    border-radius: 10px;
    color: white;
    text-decoration: none;
    font-size: 12px;
    font-weight: 600;
    transition: .2s;
}

.logout:hover {
    background: #b94d55;
    border-color: #b94d55;
}

/* KONTEN */
.main-content {
    flex: 1;
    min-width: 0;
}

.topbar {
    background: white;
    padding: 19px 30px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 1px solid #edf0e9;
}

.topbar h2 {
    margin: 0;
    font-size: 19px;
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
    width: 27px;
    height: 27px;
    display: flex;
    justify-content: center;
    align-items: center;
    border-radius: 50%;
}

.content {
    padding: 28px;
    max-width: 1550px;
    margin: auto;
}

.page-header {
    margin-bottom: 25px;
}

.page-header h1 {
    margin: 0 0 8px;
    font-size: 26px;
    color: #304b3b;
}

.page-header p {
    margin: 0;
    color: #849287;
    font-size: 13px;
}

.filter,
.card,
.table-box {
    background: white;
    padding: 22px;
    border-radius: 17px;
    margin-bottom: 22px;
    border: 1px solid #e9eee6;
    box-shadow: 0 4px 15px #344b3510;
}

.section-title {
    font-size: 16px;
    color: #35483b;
    margin: 0 0 18px;
}

.filter form {
    display: flex;
    align-items: end;
    flex-wrap: wrap;
    gap: 16px;
}

.filter label {
    display: block;
    margin-bottom: 8px;
    font-size: 12px;
    font-weight: bold;
    color: #526657;
}

input {
    padding: 11px 13px;
    border: 1px solid #dce5d9;
    border-radius: 10px;
    font-family: Arial, sans-serif;
    color: #35483b;
    background: #fbfcfa;
    outline: none;
}

input:focus {
    border-color: #78977c;
}

.btn {
    display: inline-block;
    padding: 12px 18px;
    border-radius: 10px;
    background: #496c50;
    color: white;
    text-decoration: none;
    border: none;
    cursor: pointer;
    font-weight: bold;
    font-size: 12px;
    transition: .2s;
}

.btn:hover {
    background: #304b3b;
}

.summary {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 17px;
}

.card p {
    color: #849287;
    margin: 0 0 12px;
    font-size: 12px;
    font-weight: 600;
}

.card h2 {
    margin: 0;
    color: #496c50;
    font-size: 24px;
}

.table-box {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 650px;
}

th, td {
    padding: 14px;
    border-bottom: 1px solid #edf1eb;
    text-align: left;
    font-size: 12px;
}

th {
    background: #f5f8f2;
    color: #758477;
    font-size: 11px;
}

td {
    color: #526257;
}

tbody tr:hover {
    background: #fafcf9;
}

.empty {
    text-align: center;
    color: #849287;
    padding: 28px;
}

@media (max-width: 700px) {
    .layout {
        display: block;
    }

    .sidebar {
        width: 100%;
        min-width: 0;
        padding: 17px;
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

    .summary {
        grid-template-columns: 1fr;
    }

    .filter form {
        align-items: stretch;
        flex-direction: column;
    }

    .filter input,
    .filter .btn {
        width: 100%;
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
            <a href="dashboard_owner.php">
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

            <a href="laporan.php" class="active">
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
            <h2>Laporan Penjualan</h2>

            <div class="profile">
                <span class="profile-icon">👤</span>
                <?= eLaporan($_SESSION['nama'] ?? 'Owner/Manager') ?>
            </div>
        </header>

        <main class="content">

            <div class="page-header">
                <h1>Laporan Penjualan</h1>
                <p>Ringkasan penjualan kantin berdasarkan tanggal.</p>
            </div>

            <div class="filter">
                <h2 class="section-title">Filter Periode Laporan</h2>

                <form method="GET">
                    <div>
                        <label for="awal">Tanggal Awal</label>
                        <input
                            type="date"
                            id="awal"
                            name="awal"
                            value="<?= eLaporan($tanggal_awal) ?>"
                            required
                        >
                    </div>

                    <div>
                        <label for="akhir">Tanggal Akhir</label>
                        <input
                            type="date"
                            id="akhir"
                            name="akhir"
                            value="<?= eLaporan($tanggal_akhir) ?>"
                            required
                        >
                    </div>

                    <button type="submit" class="btn">
                        Tampilkan Laporan
                    </button>
                </form>
            </div>

            <div class="summary">

                <div class="card">
                    <p>Jumlah Transaksi</p>
                    <h2>
                        <?= number_format((int)$ringkasan['jumlah_transaksi'], 0, ',', '.') ?>
                    </h2>
                </div>

                <div class="card">
                    <p>Total Pendapatan</p>
                    <h2>
                        <?= rupiahLaporan($ringkasan['total_pendapatan']) ?>
                    </h2>
                </div>

            </div>

            <div class="table-box">
                <h2 class="section-title">Detail Penjualan</h2>

                <table>
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>ID Transaksi</th>
                            <th>Tanggal</th>
                            <th>Kasir</th>
                            <th>Total</th>
                            <th>Diskon</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if (mysqli_num_rows($transaksi) > 0): ?>
                            <?php $no = 1; ?>

                            <?php while ($row = mysqli_fetch_assoc($transaksi)): ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><?= (int)$row['id_transaksi'] ?></td>
                                    <td><?= eLaporan($row['tanggal']) ?></td>
                                    <td><?= eLaporan($row['nama'] ?? '-') ?></td>
                                    <td><?= rupiahLaporan($row['total']) ?></td>
                                    <td><?= rupiahLaporan($row['diskon']) ?></td>
                                </tr>
                            <?php endwhile; ?>

                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="empty">
                                    Belum ada transaksi pada periode ini.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </main>
    </div>
</div>
</body>
</html>
