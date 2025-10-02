<?php
// File: controllers/AuthController.php

session_start();

// Mengimpor file koneksi dan model yang dibutuhkan
require_once '../config/database.php';
require_once '../models/User.php';

$action = $_GET['action'] ?? '';

// ==========================================================
// --- BAGIAN REGISTRASI (Menggunakan Model) ---
// ==========================================================
if ($action == 'register' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama = $_POST['nama'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? '';

    if (empty($nama) || empty($email) || empty($password) || empty($role)) {
        die("Error: Semua kolom harus diisi!");
    }

    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    $result = createUser($pdo, $nama, $email, $hashedPassword, $role);

    if ($result === true) {
        header("Location: ../views/auth/login.php?status=register_success");
        exit();
    } else {
        die("Error saat registrasi: " . $result);
    }
}

// ==========================================================
// --- BAGIAN LOGIN (Menggunakan Model) ---
// ==========================================================
if ($action == 'login' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        die("Email dan password harus diisi!");
    }

    $user = getUserByEmail($pdo, $email);

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_nama'] = $user['nama'];
        $_SESSION['user_role'] = $user['role'];

        // PERBAIKAN DI SINI: ../../ diubah menjadi ../
        header("Location: ../dashboard.php"); 
        exit();
    } else {
        header("Location: ../views/auth/login.php?status=login_failed");
        exit();
    }
}

// ==========================================================
// --- BAGIAN LOGOUT (Tidak perlu model) ---
// ==========================================================
if ($action == 'logout') {
    session_unset();
    session_destroy();
    header("Location: ../views/auth/login.php?status=logged_out");
    exit();
}