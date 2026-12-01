
<?php
require_once 'auth.php';
require_once 'connection.php';

if (($_SESSION['role'] ?? '') !== 'owner_manager') {
    header("Location: dashboard_kasir.php");
    exit;
}

$pesan = "";
$error = "";

// Tambah pengguna
if (isset($_POST['tambah'])) {
    $nama = trim($_POST['nama']);
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if ($nama === "" || $username === "" || $password === "") {
        $error = "Semua kolom wajib diisi.";
    } else {
        $cek = mysqli_prepare($conn, "SELECT id_user FROM users WHERE username = ?");
        mysqli_stmt_bind_param($cek, "s", $username);
        mysqli_stmt_execute($cek);
        $hasil = mysqli_stmt_get_result($cek);

        if (mysqli_num_rows($hasil) > 0) {
            $error = "Username sudah digunakan.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $role = "kasir";

            $stmt = mysqli_prepare($conn,
                "INSERT INTO users (nama, username, password, role)
                 VALUES (?, ?, ?, ?)"
            );
            mysqli_stmt_bind_param($stmt, "ssss", $nama, $username, $hash, $role);

            if (mysqli_stmt_execute($stmt)) {
                $pesan = "Akun kasir berhasil ditambahkan.";
            } else {
                $error = "Gagal menambahkan akun.";
            }
            mysqli_stmt_close($stmt);
        }
        mysqli_stmt_close($cek);
    }
}

// Hapus pengguna
if (isset($_GET['hapus'])) {
    $id = (int) $_GET['hapus'];

    $stmt = mysqli_prepare($conn,
        "DELETE FROM users WHERE id_user = ? AND role = 'kasir'"
    );
    mysqli_stmt_bind_param($stmt, "i", $id);

    if (mysqli_stmt_execute($stmt)) {
        if (mysqli_stmt_affected_rows($stmt) > 0) {
            $pesan = "Akun kasir berhasil dihapus.";
        } else {
            $error = "Akun tidak ditemukan atau tidak bisa dihapus.";
        }
    } else {
        $error = "Akun tidak bisa dihapus karena masih memiliki riwayat transaksi.";
    }

    mysqli_stmt_close($stmt);
}

// Ambil daftar kasir
$result = mysqli_query($conn,
    "SELECT id_user, nama, username, created_at
     FROM users
     WHERE role = 'kasir'
     ORDER BY id_user DESC"
);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manajemen Pengguna | POS Kantin</title>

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
    margin-bottom: 24px;
}

.page-header h1 {
    margin: 0 0 8px;
    font-size: 25px;
    color: #35483b;
}

.page-header p {
    margin: 0;
    color: #849287;
    font-size: 13px;
}

.card {
    background: white;
    padding: 23px;
    border-radius: 17px;
    margin-bottom: 22px;
    border: 1px solid #e9eee6;
    box-shadow: 0 4px 15px #344b3510;
}

.card h2 {
    margin: 0 0 20px;
    font-size: 16px;
    color: #35483b;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 15px;
    margin-bottom: 18px;
}

.form-grid label {
    display: block;
    font-size: 12px;
    font-weight: 700;
    color: #526657;
    margin-bottom: 8px;
}

input {
    width: 100%;
    padding: 11px 13px;
    border: 1px solid #dce5d9;
    border-radius: 10px;
    background: #fbfcfa;
    color: #35483b;
    font-family: Arial, sans-serif;
    outline: none;
}

input:focus {
    border-color: #78977c;
}

button, .btn {
    display: inline-block;
    border: none;
    padding: 11px 16px;
    border-radius: 9px;
    background: #496c50;
    color: white;
    text-decoration: none;
    cursor: pointer;
    font-size: 12px;
    font-weight: 700;
    transition: .2s;
}

button:hover, .btn:hover {
    background: #304b3b;
}

.hapus {
    background: #bd6262;
}

.hapus:hover {
    background: #a94444;
}

.pesan {
    background: #e8f4e6;
    color: #426c48;
    padding: 11px 14px;
    border-radius: 9px;
    font-size: 12px;
    margin-bottom: 16px;
}

.error {
    background: #fcebea;
    color: #b94d4d;
    padding: 11px 14px;
    border-radius: 9px;
    font-size: 12px;
    margin-bottom: 16px;
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 550px;
}

th, td {
    padding: 14px 13px;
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

tbody tr:hover {
    background: #fbfcf9;
}

.empty {
    text-align: center;
    color: #9aa59a;
    padding: 28px;
}

@media (max-width: 850px) {
    .form-grid {
        grid-template-columns: 1fr 1fr;
    }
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

    .form-grid {
        grid-template-columns: 1fr;
    }

    .card {
        padding: 18px;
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

            <a href="laporan.php">
                <span class="nav-icon">📊</span> Laporan
            </a>

            <a href="pengguna.php" class="active">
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
            <h2>Manajemen Pengguna</h2>

            <div class="profile">
                <span class="profile-icon">👤</span>
                <?= htmlspecialchars($_SESSION['nama'] ?? 'Owner/Manager', ENT_QUOTES, 'UTF-8') ?>
            </div>
        </header>

        <main class="content">

            <div class="page-header">
                <h1>Manajemen Pengguna</h1>
                <p>Kelola akun kasir kantin.</p>
            </div>

            <section class="card">
                <h2>➕ Tambah Akun Kasir</h2>

                <?php if ($pesan): ?>
                    <div class="pesan">
                        <?= htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="error">
                        <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <div class="form-grid">

                        <div>
                            <label for="nama">Nama Kasir</label>
                            <input type="text" id="nama" name="nama" required>
                        </div>

                        <div>
                            <label for="username">Username</label>
                            <input type="text" id="username" name="username" required>
                        </div>

                        <div>
                            <label for="password">Password</label>
                            <input type="password" id="password" name="password" required>
                        </div>

                    </div>

                    <button type="submit" name="tambah">
                        + Tambah Kasir
                    </button>
                </form>
            </section>

            <section class="card">
                <h2>👥 Daftar Akun Kasir</h2>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>Nama</th>
                                <th>Username</th>
                                <th>Tanggal Dibuat</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>

                        <tbody>
                        <?php if (mysqli_num_rows($result) > 0): ?>
                            <?php $no = 1; ?>

                            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><?= htmlspecialchars($row['nama'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($row['username'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($row['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td>
                                        <a
                                            class="btn hapus"
                                            href="pengguna.php?hapus=<?= (int)$row['id_user'] ?>"
                                            onclick="return confirm('Yakin ingin menghapus akun ini?')"
                                        >
                                            Hapus
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>

                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="empty">
                                    Belum ada akun kasir.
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
