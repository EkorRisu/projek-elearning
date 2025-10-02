<?php
// File: controllers/MateriController.php

session_start();
require_once '../config/database.php';

$action = $_GET['action'] ?? '';

if ($action == 'create' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'guru') {
        die("Akses ditolak.");
    }
    $judul = $_POST['judul'] ?? '';
    $kelas_id = $_POST['kelas_id'] ?? 0;

    if (isset($_FILES['file_materi']) && $_FILES['file_materi']['error'] == 0) {
        $target_dir = "../public/uploads/materi/";
        $file_name = time() . '_' . basename($_FILES["file_materi"]["name"]);
        $target_file = $target_dir . $file_name;
        $file_type = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

        if ($_FILES["file_materi"]["size"] > 5000000) { // Batas 5MB
            die("Maaf, ukuran file terlalu besar. Maksimal 5 MB.");
        }

        // --- VALIDASI TIPE FILE DIAKTIFKAN KEMBALI SESUAI PERMINTAAN ANDA ---
        $allowed_types = ['pdf', 'ppt', 'pptx', 'doc', 'docx', 'zip', 'rar', 'jpeg', 'png', 'jpg', 'mp4'];
        if (!in_array($file_type, $allowed_types)) {
            die("Maaf, hanya format file yang diizinkan: " . implode(', ', $allowed_types));
        }

        if (move_uploaded_file($_FILES["file_materi"]["tmp_name"], $target_file)) {
            try {
                $sql = "INSERT INTO materi (kelas_id, judul, nama_file, path_file) VALUES (?, ?, ?, ?)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$kelas_id, $judul, $file_name, $target_file]);
                header("Location: ../views/kelas/show.php?id=" . $kelas_id . "&status=upload_success");
                exit();
            } catch (PDOException $e) {
                die("Gagal menyimpan data ke database: " . $e->getMessage());
            }
        } else {
            die("Maaf, terjadi error saat mengunggah file Anda.");
        }
    } else {
        die("Tidak ada file yang diunggah atau terjadi error.");
    }
}   