<?php
session_start();

if (isset($_SESSION['id_user'])) {
    if (($_SESSION['role'] ?? '') === 'owner_manager') {
        header('Location: dashboard_owner.php');
    } elseif (($_SESSION['role'] ?? '') === 'kasir') {
        header('Location: dashboard_kasir.php');
    } else {
        header('Location: login.php');
    }
} else {
    header('Location: login.php');
}

exit;