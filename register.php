
<?php
require_once 'connection.php';

$pesan = "";
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi'] ?? '';

    if ($nama === '' || $username === '' || $password === '') {
        $error = "Semua kolom wajib diisi.";
    } elseif (strlen($password) < 8) {
        $error = "Password minimal 8 karakter.";
    } elseif ($password !== $konfirmasi) {
        $error = "Konfirmasi password tidak cocok.";
    } else {
        $cek = mysqli_prepare(
            $conn,
            "SELECT id_user FROM users WHERE username = ?"
        );

        mysqli_stmt_bind_param($cek, "s", $username);
        mysqli_stmt_execute($cek);
        $hasil = mysqli_stmt_get_result($cek);

        if (mysqli_num_rows($hasil) > 0) {
            $error = "Username sudah digunakan.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $role = "kasir";

            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO users (nama, username, password, role)
                 VALUES (?, ?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $stmt, "ssss", $nama, $username, $hash, $role
            );

            if (mysqli_stmt_execute($stmt)) {
                header("Location: login.php?daftar=berhasil");
                exit;
            } else {
                $error = "Registrasi gagal. Silakan coba lagi.";
            }

            mysqli_stmt_close($stmt);
        }

        mysqli_stmt_close($cek);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi | POS Kantin</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 25px;
            font-family: 'Segoe UI', Arial, sans-serif;
            background: linear-gradient(135deg, #f8f3e9, #e5f0e8, #f8eaf0);
        }

        .container {
            width: 440px;
            max-width: 100%;
            padding: 35px;
            background: rgba(255, 255, 255, 0.95);
            border: 1px solid white;
            border-radius: 25px;
            box-shadow: 0 15px 45px rgba(74, 99, 79, 0.12);
        }

        .logo {
            width: 70px;
            height: 70px;
            margin: 0 auto 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #e4f0e5;
            border-radius: 22px;
            font-size: 34px;
        }

        h2 {
            margin: 0;
            text-align: center;
            color: #365746;
            font-size: 25px;
            font-weight: 750;
        }

        .subtitle {
            margin: 10px 0 25px;
            text-align: center;
            color: #89958b;
            font-size: 14px;
        }

        .message {
            padding: 12px;
            margin-bottom: 17px;
            border-radius: 12px;
            text-align: center;
            font-size: 13px;
        }

        .error {
            color: #b94c59;
            background: #fff0f1;
            border: 1px solid #f8d9dd;
        }

        label {
            display: block;
            margin: 15px 0 8px;
            color: #52665a;
            font-size: 14px;
            font-weight: 650;
        }

        input {
            width: 100%;
            padding: 13px 14px;
            border: 1px solid #dce6dc;
            border-radius: 12px;
            outline: none;
            background: #fbfdfb;
            color: #405347;
            font-size: 14px;
            transition: 0.2s;
        }

        input:focus {
            border-color: #83ad8d;
            box-shadow: 0 0 0 3px rgba(131, 173, 141, 0.15);
        }

        button {
            width: 100%;
            margin-top: 25px;
            padding: 14px;
            border: none;
            border-radius: 12px;
            background: #648b70;
            color: white;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: 0.2s;
        }

        button:hover {
            background: #52785e;
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(82, 120, 94, 0.2);
        }

        .link {
            margin-top: 22px;
            text-align: center;
            color: #89958b;
            font-size: 13px;
        }

        a {
            color: #648b70;
            text-decoration: none;
            font-weight: 700;
        }

        a:hover {
            color: #365746;
            text-decoration: underline;
        }

        .footer {
            margin-top: 25px;
            text-align: center;
            color: #a3ada4;
            font-size: 11px;
        }

        @media (max-width: 480px) {
            .container {
                padding: 28px 23px;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <div class="logo">🛍️</div>

    <h2>Buat Akun Baru</h2>
    <p class="subtitle">
        Daftar sebagai kasir dan mulai gunakan POS Kantin!
    </p>

    <?php if ($error !== ''): ?>
        <div class="message error">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <label for="nama">Nama Lengkap</label>
        <input
            type="text"
            id="nama"
            name="nama"
            placeholder="Masukkan nama lengkap"
            value="<?= htmlspecialchars($_POST['nama'] ?? '') ?>"
            required
        >

        <label for="username">Username</label>
        <input
            type="text"
            id="username"
            name="username"
            placeholder="Buat username"
            value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
            required
        >

        <label for="password">Password</label>
        <input
            type="password"
            id="password"
            name="password"
            placeholder="Minimal 8 karakter"
            minlength="8"
            required
        >

        <label for="konfirmasi">Konfirmasi Password</label>
        <input
            type="password"
            id="konfirmasi"
            name="konfirmasi"
            placeholder="Ulangi password"
            minlength="8"
            required
        >

        <button type="submit">Daftar Sekarang ✨</button>

    </form>

    <div class="link">
        Sudah punya akun?
        <a href="login.php">Login di sini</a>
    </div>

    <div class="footer">
        © 2026 POS Kantin · Made with ♡
    </div>

</div>

</body>
</html>
