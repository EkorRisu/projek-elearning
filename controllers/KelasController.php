<?php
// File: controllers/KelasController.php

session_start();
require_once '../config/database.php';

// Fungsi bantuan untuk membuat kode unik
function generateUniqueCode($length = 6) {
    $characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $code = '';
    for ($i = 0; $i < $length; $i++) {
        $code .= $characters[rand(0, strlen($characters) - 1)];
    }
    return $code;
}

$action = $_GET['action'] ?? '';

// =============================================
// --- AKSI UNTUK MEMBUAT KELAS (GURU) ---
// =============================================
if ($action == 'create' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    // ... (kode untuk membuat kelas yang sudah ada, tidak perlu diubah)
    if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'guru') {
        die("Akses ditolak. Anda bukan guru.");
    }
    $nama_kelas = $_POST['nama_kelas'] ?? '';
    $guru_id = $_SESSION['user_id'];
    if (empty($nama_kelas)) {
        die("Nama kelas harus diisi.");
    }
    $kode_kelas = generateUniqueCode();
    try {
        $sql = "INSERT INTO kelas (nama_kelas, kode_kelas, guru_id) VALUES (?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$nama_kelas, $kode_kelas, $guru_id]);
        header("Location: ../../dashboard.php?status=class_created_success");
        exit();
    } catch (PDOException $e) {
        die("Gagal membuat kelas: " . $e->getMessage());
    }
}

// ==========================================================
// --- AKSI GABUNG KELAS (SISWA) --- KODE BARU ---
// ==========================================================
if ($action == 'join' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    // 1. Pastikan yang mengakses adalah siswa yang sudah login
    if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'siswa') {
        die("Akses ditolak. Anda bukan siswa.");
    }

    $kode_kelas = $_POST['kode_kelas'] ?? '';
    $siswa_id = $_SESSION['user_id'];

    if (empty($kode_kelas)) {
        die("Kode kelas harus diisi.");
    }

    try {
        // 2. Cari kelas berdasarkan kode yang dimasukkan
        $sql = "SELECT id FROM kelas WHERE kode_kelas = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$kode_kelas]);
        $kelas = $stmt->fetch();

        // Jika kelas tidak ditemukan, kembalikan dengan pesan error
        if (!$kelas) {
            header("Location: ../../dashboard.php?status=join_failed_invalid_code");
            exit();
        }
        
        $kelas_id = $kelas['id'];

        // 3. Cek apakah siswa sudah terdaftar di kelas ini sebelumnya
        $sql_check = "SELECT id FROM kelas_siswa WHERE kelas_id = ? AND siswa_id = ?";
        $stmt_check = $pdo->prepare($sql_check);
        $stmt_check->execute([$kelas_id, $siswa_id]);
        if ($stmt_check->fetch()) {
            header("Location: ../../dashboard.php?status=join_failed_already_enrolled");
            exit();
        }

        // 4. Jika semua validasi lolos, daftarkan siswa ke kelas
        $sql_insert = "INSERT INTO kelas_siswa (kelas_id, siswa_id) VALUES (?, ?)";
        $stmt_insert = $pdo->prepare($sql_insert);
        $stmt_insert->execute([$kelas_id, $siswa_id]);

        // Redirect ke dashboard dengan pesan sukses
        header("Location: ../../dashboard.php?status=join_success");
        exit();

    } catch (PDOException $e) {
        die("Gagal bergabung ke kelas: " . $e->getMessage());
    }
}