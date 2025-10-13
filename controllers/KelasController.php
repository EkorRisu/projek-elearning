<?php
// File: controllers/KelasController.php

session_start();
require_once '../config/database.php';

// Fungsi bantuan untuk membuat kode unik
function generateUniqueCode($length = 6)
{
    $characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $code = '';
    for ($i = 0; $i < $length; $i++) {
        $code .= $characters[rand(0, strlen($characters) - 1)];
    }
    return $code;
}

$action = $_GET['action'] ?? '';

// // --- AKSI MEMBUAT KELAS BARU (GURU) ---
// if ($action == 'create' && $_SERVER['REQUEST_METHOD'] == 'POST') {
//     if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'guru') {
//         die("Akses ditolak.");
//     }

//     $nama_kelas = $_POST['nama_kelas'] ?? '';
//     $mapel_id = $_POST['mapel_id'] ?? null; // BARU: Ambil mapel_id
//     $guru_id = $_SESSION['user_id'];

//     if (empty($nama_kelas) || empty($mapel_id)) {
//         die("Nama kelas dan mata pelajaran wajib diisi.");
//     }

//     // Buat kode kelas unik
//     $kode_kelas = substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, 6);

//     try {
//         // BARU: Tambahkan mapel_id ke dalam query INSERT
//         $sql = "INSERT INTO kelas (nama_kelas, guru_id, mapel_id, kode_kelas) VALUES (?, ?, ?, ?)";
//         $stmt = $pdo->prepare($sql);

//         // BARU: Tambahkan $mapel_id ke dalam execute
//         if ($stmt->execute([$nama_kelas, $guru_id, $mapel_id, $kode_kelas])) {
//             header("Location: ../../dashboard.php?status=class_created_success");
//             exit();
//         } else {
//             die("Gagal membuat kelas.");
//         }
//     } catch (PDOException $e) {
//         die("Database error: " . $e->getMessage());
//     }
// }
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
