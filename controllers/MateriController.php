<?php
// File: controllers/MateriController.php

session_start();
require_once '../config/database.php';

$action = $_GET['action'] ?? '';

// ==========================================================
// --- AKSI 1: GURU MEMBUAT MATERI BARU (DENGAN DESKRIPSI) ---
// ==========================================================
if ($action == 'create' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'guru') {
        die("Akses ditolak.");
    }

    $judul = $_POST['judul'] ?? '';
    $deskripsi = $_POST['deskripsi'] ?? ''; // Ambil data deskripsi
    $kelas_id = $_POST['kelas_id'] ?? 0;

    // Validasi: Judul wajib diisi. Deskripsi atau File salah satunya harus ada.
    if (empty($judul) || (empty($deskripsi) && (!isset($_FILES['file_materi']) || $_FILES['file_materi']['error'] != 0))) {
        die("Judul wajib diisi, dan setidaknya harus ada Deskripsi atau File yang diunggah.");
    }

    $nama_file_baru = null;
    $path_file_baru = null;

    // Proses file hanya jika ada yang diunggah
    if (isset($_FILES['file_materi']) && $_FILES['file_materi']['error'] == 0 && !empty($_FILES['file_materi']['name'])) {
        $target_dir = "../public/uploads/materi/";
        $nama_file_baru = time() . '_' . basename($_FILES["file_materi"]["name"]);
        $path_file_baru = $target_dir . $nama_file_baru;
        $file_type = strtolower(pathinfo($path_file_baru, PATHINFO_EXTENSION));

        if ($_FILES["file_materi"]["size"] > 5000000) { // Batas 5MB
            die("Maaf, ukuran file terlalu besar. Maksimal 5 MB.");
        }

        $allowed_types = ['pdf', 'ppt', 'pptx', 'doc', 'docx', 'zip', 'rar', 'jpeg', 'png', 'jpg', 'mp4', 'webp'];
        if (!in_array($file_type, $allowed_types)) {
            die("Maaf, format file tidak diizinkan.");
        }

        if (!move_uploaded_file($_FILES["file_materi"]["tmp_name"], $path_file_baru)) {
            die("Maaf, terjadi error saat mengunggah file Anda.");
        }
    }

    try {
        $sql = "INSERT INTO materi (kelas_id, judul, deskripsi, nama_file, path_file) VALUES (?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$kelas_id, $judul, $deskripsi, $nama_file_baru, $path_file_baru]);
        header("Location: ../views/kelas/show.php?id=" . $kelas_id . "&status=upload_success");
        exit();
    } catch (PDOException $e) {
        die("Gagal menyimpan data ke database: " . $e->getMessage());
    }
}

// ==========================================================
// --- AKSI 2: GURU MENGHAPUS MATERI ---
// ==========================================================
if ($action == 'delete' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'guru') {
        die("Akses ditolak.");
    }

    $materi_id = $_POST['materi_id'] ?? 0;
    $kelas_id = $_POST['kelas_id'] ?? 0;
    $user_id = $_SESSION['user_id'];

    try {
        // Keamanan: Pastikan guru adalah pemilik materi yang akan dihapus
        $stmt_check = $pdo->prepare(
            "SELECT m.id, m.path_file FROM materi m 
             JOIN kelas k ON m.kelas_id = k.id 
             WHERE m.id = ? AND k.guru_id = ?"
        );
        $stmt_check->execute([$materi_id, $user_id]);
        $materi_to_delete = $stmt_check->fetch();

        if ($materi_to_delete) {
            // Hapus file fisik jika ada
            if (!empty($materi_to_delete['path_file']) && file_exists($materi_to_delete['path_file'])) {
                unlink($materi_to_delete['path_file']);
            }

            // Hapus record dari database
            $stmt_delete = $pdo->prepare("DELETE FROM materi WHERE id = ?");
            $stmt_delete->execute([$materi_id]);

            header("Location: ../views/kelas/show.php?id=" . $kelas_id . "&status=materi_deleted_success");
            exit();
        } else {
            die("Akses ditolak atau materi tidak ditemukan.");
        }
    } catch (PDOException $e) {
        die("Gagal menghapus materi: " . $e->getMessage());
    }
}
