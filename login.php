
<?php
session_start();
require_once 'connection.php';

$error = '';
$pesan = '';

if (isset($_GET['daftar']) && $_GET['daftar'] === 'berhasil') {
    $pesan = 'Registrasi berhasil! Silakan login 💗';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = mysqli_prepare(
        $conn,
        "SELECT id_user, nama, username, password, role
         FROM users WHERE username = ?"
    );

    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);

        $_SESSION['id_user'] = $user['id_user'];
        $_SESSION['nama'] = $user['nama'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];

        if ($user['role'] === 'owner_manager') {
            header('Location: dashboard_owner.php');
        } else {
            header('Location: dashboard_kasir.php');
        }
        exit;
    } else {
        $error = 'Username atau password salah!';
    }

    mysqli_stmt_close($stmt);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | POS Kantin</title>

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

        .login-box {
            width: 420px;
            max-width: 100%;
            padding: 40px 35px;
            background: rgba(255, 255, 255, 0.94);
            border: 1px solid #ffffff;
            border-radius: 25px;
            box-shadow: 0 15px 45px rgba(74, 99, 79, 0.12);
        }

        .logo {
            width: 78px;
            height: 78px;
            margin: 0 auto 18px;
            display: flex;
            justify-content: center;
            align-items: center;
            border-radius: 24px;
            background: #e4f0e5;
            font-size: 38px;
        }

        h2 {
            margin: 0;
            color: #365746;
            text-align: center;
            font-size: 27px;
            font-weight: 750;
        }

        .subtitle {
            margin: 10px 0 28px;
            color: #89958b;
            text-align: center;
            font-size: 14px;
        }

        .message {
            padding: 12px 14px;
            margin-bottom: 18px;
            border-radius: 12px;
            font-size: 13px;
            text-align: center;
        }

        .error {
            color: #b94c59;
            background: #fff0f1;
            border: 1px solid #f8d9dd;
        }

        .success {
            color: #39744d;
            background: #edf8ee;
            border: 1px solid #d7ebd9;
        }

        label {
            display: block;
            margin: 17px 0 8px;
            color: #52665a;
            font-size: 14px;
            font-weight: 650;
        }

        input {
            width: 100%;
            padding: 14px 15px;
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
            margin-top: 27px;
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

        .register-link {
            margin-top: 23px;
            color: #89958b;
            text-align: center;
            font-size: 13px;
        }

        .register-link a {
            color: #648b70;
            text-decoration: none;
            font-weight: 700;
        }

        .register-link a:hover {
            color: #365746;
            text-decoration: underline;
        }

        .footer {
            margin-top: 28px;
            color: #a3ada4;
            text-align: center;
            font-size: 11px;
        }

        @media (max-width: 480px) {
            .login-box {
                padding: 32px 24px;
            }
        }
    </style>
</head>

<body>

    <div class="login-box">

        <div class="logo">🛒</div>

        <h2>POS Kantin</h2>
        <p class="subtitle">
            Selamat datang! Silakan login untuk melanjutkan.
        </p>

        <?php if ($pesan !== ''): ?>
            <div class="message success">
                <?= htmlspecialchars($pesan) ?>
            </div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="message error">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <label for="username">Username</label>
            <input
                type="text"
                id="username"
                name="username"
                placeholder="Masukkan username"
                required
            >

            <label for="password">Password</label>
            <input
                type="password"
                id="password"
                name="password"
                placeholder="Masukkan password"
                required
            >

            <button type="submit">Login Sekarang ✨</button>

        </form>

        <div class="register-link">
            Belum punya akun?
            <a href="register.php">Daftar di sini</a>
        </div>

        <div class="footer">
            © 2026 POS Kantin · Made with ♡
        </div>

    </div>

</body>
</html>
