
<?php
require_once 'auth.php';
require_once 'connection.php';

if (($_SESSION['role'] ?? '') !== 'owner_manager') {
    header('Location: dashboard_kasir.php');
    exit;
}

$error = '';
$sukses = '';

if (isset($_GET['sukses'])) {
    $sukses = 'Data barang berhasil disimpan!';
}

$id_edit = 0;
$data_edit = [
    'nama_barang' => '',
    'id_kategori' => '',
    'harga' => '',
    'stok' => ''
];

// HAPUS BARANG
if (isset($_GET['hapus'])) {
    $id = (int) $_GET['hapus'];

    $stmt = mysqli_prepare(
        $conn,
        "DELETE FROM products WHERE id_barang = ?"
    );
    mysqli_stmt_bind_param($stmt, "i", $id);

    if (mysqli_stmt_execute($stmt)) {
        if (mysqli_stmt_affected_rows($stmt) > 0) {
            mysqli_stmt_close($stmt);
            header('Location: barang.php?sukses=1');
            exit;
        } else {
            $error = 'Barang tidak ditemukan.';
        }
    } else {
        $error = 'Barang tidak bisa dihapus karena mungkin sudah digunakan dalam transaksi.';
    }

    mysqli_stmt_close($stmt);
}

// AMBIL DATA UNTUK DIEDIT
if (isset($_GET['edit'])) {
    $id_edit = (int) $_GET['edit'];

    $stmt = mysqli_prepare(
        $conn,
        "SELECT id_barang, nama_barang, id_kategori, harga, stok
         FROM products WHERE id_barang = ?"
    );
    mysqli_stmt_bind_param($stmt, "i", $id_edit);
    mysqli_stmt_execute($stmt);
    $hasil_edit = mysqli_stmt_get_result($stmt);
    $row_edit = mysqli_fetch_assoc($hasil_edit);
    mysqli_stmt_close($stmt);

    if ($row_edit) {
        $data_edit = $row_edit;
    } else {
        $error = 'Barang tidak ditemukan.';
        $id_edit = 0;
    }
}

// TAMBAH DAN UPDATE BARANG
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_barang = trim($_POST['nama_barang'] ?? '');
    $id_kategori = (int) ($_POST['id_kategori'] ?? 0);
    $harga = $_POST['harga'] ?? '';
    $stok = $_POST['stok'] ?? '';
    $id = (int) ($_POST['id_barang'] ?? 0);

    $data_edit = [
        'nama_barang' => $nama_barang,
        'id_kategori' => $id_kategori,
        'harga' => $harga,
        'stok' => $stok
    ];
    $id_edit = $id;

    if (
        $nama_barang === '' ||
        strlen($nama_barang) > 100 ||
        $id_kategori < 1 ||
        !is_numeric($harga) ||
        !is_numeric($stok) ||
        (float)$harga < 0 ||
        (float)$harga > 9999999999.99 ||
        (int)$stok < 0 ||
        (float)$stok != (int)$stok
    ) {
        $error = 'Periksa kembali nama, kategori, harga, dan stok barang.';
    } else {
        $cek = mysqli_prepare(
            $conn,
            "SELECT id_kategori FROM categories WHERE id_kategori = ?"
        );
        mysqli_stmt_bind_param($cek, "i", $id_kategori);
        mysqli_stmt_execute($cek);
        $kategori_ada = mysqli_stmt_get_result($cek)->num_rows > 0;
        mysqli_stmt_close($cek);

        if (!$kategori_ada) {
            $error = 'Kategori tidak ditemukan.';
        } else {
            if ($id > 0) {
                $stmt = mysqli_prepare(
                    $conn,
                    "UPDATE products
                     SET nama_barang = ?, id_kategori = ?, harga = ?, stok = ?
                     WHERE id_barang = ?"
                );
                mysqli_stmt_bind_param(
                    $stmt, "sidii",
                    $nama_barang, $id_kategori, $harga, $stok, $id
                );
            } else {
                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO products
                     (nama_barang, id_kategori, harga, stok)
                     VALUES (?, ?, ?, ?)"
                );
                mysqli_stmt_bind_param(
                    $stmt, "sidi",
                    $nama_barang, $id_kategori, $harga, $stok
                );
            }

            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                header('Location: barang.php?sukses=1');
                exit;
            } else {
                $error = 'Data barang gagal disimpan.';
                mysqli_stmt_close($stmt);
            }
        }
    }
}

$kategori = mysqli_query(
    $conn,
    "SELECT id_kategori, nama_kategori
     FROM categories ORDER BY nama_kategori"
);

$barang = mysqli_query(
    $conn,
    "SELECT p.id_barang, p.nama_barang, p.harga,
       p.stok, p.gambar, c.nama_kategori
     FROM products p
     JOIN categories c ON p.id_kategori = c.id_kategori
     ORDER BY p.id_barang DESC"
);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Data Barang | POS Kantin</title>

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

/* SIDEBAR OWNER - TETAP */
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
    transition: background-color .2s, color .2s;
    white-space: nowrap;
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

/* KONTEN */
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

/* JUDUL HALAMAN */
.page-heading {
    margin-bottom: 25px;
}

.page-heading h1 {
    color: #35483b;
    font-size: 25px;
    margin: 0 0 8px;
}

.subtitle {
    color: #829184;
    margin: 0;
    font-size: 13px;
}

/* PANEL */
.panel {
    background: white;
    padding: 25px;
    border-radius: 18px;
    margin-bottom: 23px;
    box-shadow: 0 4px 15px #344b3510;
    border: 1px solid #e9eee6;
}

.panel h2 {
    color: #35483b;
    font-size: 16px;
    margin: 0 0 20px;
}

/* FORM */
.form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0 20px;
}

.form-group {
    min-width: 0;
}

label {
    display: block;
    font-size: 12px;
    font-weight: 650;
    color: #526b56;
    margin-bottom: 8px;
}

input, select {
    width: 100%;
    padding: 13px 14px;
    margin: 0 0 19px;
    border: 1px solid #dce6d9;
    border-radius: 11px;
    font-size: 13px;
    background: #fcfdfb;
    color: #34483a;
    font-family: inherit;
}

input:focus, select:focus {
    outline: none;
    border-color: #83ad89;
    box-shadow: 0 0 0 3px #83ad8920;
    background: white;
}

input::placeholder {
    color: #aab5aa;
}

button {
    width: 100%;
    padding: 13px;
    margin-top: 3px;
    background: #638d6b;
    color: white;
    border: none;
    border-radius: 11px;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    transition: background-color .2s;
    font-family: inherit;
}

button:hover {
    background: #496f52;
}

.batal {
    display: inline-block;
    margin-top: 15px;
    color: #638d6b;
    text-decoration: none;
    font-size: 12px;
    font-weight: 600;
}

/* PESAN */
.error, .sukses {
    padding: 13px 15px;
    border-radius: 11px;
    font-size: 12px;
    margin-bottom: 18px;
}

.error {
    color: #a84d4d;
    background: #fff0ef;
    border: 1px solid #f5d8d5;
}

.sukses {
    color: #477a53;
    background: #edf7ed;
    border: 1px solid #d9ebd8;
}

/* TABEL */
.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 700px;
}

th, td {
    padding: 15px 13px;
    border-bottom: 1px solid #edf1ea;
    text-align: left;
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

tbody tr:hover td {
    background: #fbfcf9;
}

tr:last-child td {
    border-bottom: none;
}

td img {
    object-fit: cover;
    border-radius: 11px;
    border: 1px solid #e8eee5;
    background: #f5f7f2;
}

.aksi {
    white-space: nowrap;
}

.aksi a {
    display: inline-block;
    color: #638d6b;
    text-decoration: none;
    margin-right: 10px;
    font-weight: 700;
}

.aksi a:hover {
    text-decoration: underline;
}

.aksi a.hapus {
    color: #c36b6b;
}

.data-kosong {
    text-align: center;
    color: #9aa69a;
    padding: 28px;
}

/* RESPONSIVE */
@media (max-width: 1100px) {
    .content {
        padding: 25px;
    }
}

@media (max-width: 700px) {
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

    .layout {
        display: block;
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

    .panel {
        padding: 20px;
    }

    .form-grid {
        grid-template-columns: 1fr;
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

            <a href="barang.php" class="active">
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
            <h2>Data Barang</h2>

            <div class="profile">
                <span class="profile-icon">👤</span>
                <?= htmlspecialchars($_SESSION['nama'] ?? 'Owner/Manager') ?>
            </div>
        </header>

        <main class="content">

            <div class="page-heading">
                <h1>Data Barang 🌷</h1>
                <p class="subtitle">
                    Kelola produk, harga, kategori, dan stok kantin.
                </p>
            </div>

            <section class="panel">
                <h2>
                    <?= $id_edit > 0 ? '✏️ Edit Barang' : '＋ Tambah Barang' ?>
                </h2>

                <?php if ($error !== ''): ?>
                    <p class="error"><?= htmlspecialchars($error) ?></p>
                <?php endif; ?>

                <?php if ($sukses !== ''): ?>
                    <p class="sukses"><?= htmlspecialchars($sukses) ?></p>
                <?php endif; ?>

                <form method="POST" action="barang.php">
                    <input type="hidden" name="id_barang"
                           value="<?= (int)$id_edit ?>">

                    <div class="form-grid">

                        <div class="form-group">
                            <label for="nama_barang">Nama Barang</label>
                            <input type="text" id="nama_barang"
                                   name="nama_barang" maxlength="100"
                                   value="<?= htmlspecialchars((string)$data_edit['nama_barang']) ?>"
                                   placeholder="Contoh: Roti Cokelat" required>
                        </div>

                        <div class="form-group">
                            <label for="id_kategori">Kategori</label>
                            <select id="id_kategori" name="id_kategori" required>
                                <option value="">-- Pilih Kategori --</option>

                                <?php while ($k = mysqli_fetch_assoc($kategori)): ?>
                                    <option value="<?= (int)$k['id_kategori'] ?>"
                                        <?= (int)$data_edit['id_kategori'] === (int)$k['id_kategori'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($k['nama_kategori']) ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="harga">Harga (Rp)</label>
                            <input type="number" id="harga" name="harga"
                                   min="0" max="9999999999.99" step="0.01"
                                   value="<?= htmlspecialchars((string)$data_edit['harga']) ?>"
                                   placeholder="Contoh: 5000" required>
                        </div>

                        <div class="form-group">
                            <label for="stok">Stok Barang</label>
                            <input type="number" id="stok" name="stok"
                                   min="0" step="1"
                                   value="<?= htmlspecialchars((string)$data_edit['stok']) ?>"
                                   placeholder="Contoh: 15" required>
                        </div>

                    </div>

                    <button type="submit">
                        <?= $id_edit > 0 ? 'Simpan Perubahan' : '＋ Tambah Barang' ?>
                    </button>

                    <?php if ($id_edit > 0): ?>
                        <a class="batal" href="barang.php">← Batal Edit</a>
                    <?php endif; ?>
                </form>
            </section>

            <section class="panel">
                <h2>🛍️ Daftar Barang</h2>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>Foto</th>
                                <th>Nama Barang</th>
                                <th>Kategori</th>
                                <th>Harga</th>
                                <th>Stok</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>

                        <tbody>
                        <?php if ($barang && mysqli_num_rows($barang) > 0): ?>
                            <?php $no = 1; ?>
                            <?php while ($b = mysqli_fetch_assoc($barang)): ?>
                                <tr>
                                    <td><?= $no++ ?></td>

                                    <td>
                                        <?php if (!empty($b['gambar'])): ?>
                                            <img
                                                src="uploads/<?= htmlspecialchars($b['gambar']) ?>"
                                                width="65" height="65"
                                                alt="<?= htmlspecialchars($b['nama_barang']) ?>">
                                        <?php else: ?>
                                            <span>📦</span>
                                        <?php endif; ?>
                                    </td>

                                    <td><?= htmlspecialchars($b['nama_barang']) ?></td>
                                    <td><?= htmlspecialchars($b['nama_kategori']) ?></td>
                                    <td>Rp <?= number_format((float)$b['harga'], 0, ',', '.') ?></td>
                                    <td><?= (int)$b['stok'] ?></td>

                                    <td class="aksi">
                                        <a href="barang.php?edit=<?= (int)$b['id_barang'] ?>">
                                            Edit
                                        </a>

                                        <a class="hapus"
                                           href="barang.php?hapus=<?= (int)$b['id_barang'] ?>"
                                           onclick="return confirm('Yakin ingin menghapus barang ini?')">
                                            Hapus
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="data-kosong">
                                    Belum ada data barang.
                                </td>
                            </tr>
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
