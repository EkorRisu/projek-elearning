<?php
// File: controllers/TugasController.php

session_start();
require_once '../config/database.php';

$action = $_GET['action'] ?? '';

// --- AKSI MEMBUAT TUGAS BARU (GURU) ---
if ($action == 'create' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'guru') {
        die("Akses ditolak.");
    }

    $kelas_id = $_POST['kelas_id'] ?? 0;
    $judul = $_POST['judul'] ?? '';
    $deskripsi = $_POST['deskripsi'] ?? '';
    $deadline = $_POST['deadline'] ?? '';
    
    // Validasi input
    if (empty($kelas_id) || empty($judul) || empty($deadline)) {
        die("Judul dan deadline tugas harus diisi.");
    }

    try {
        $sql = "INSERT INTO tugas (kelas_id, judul, deskripsi, deadline) VALUES (?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$kelas_id, $judul, $deskripsi, $deadline]);
        header("Location: ../views/kelas/show.php?id=" . $kelas_id . "&status=task_created_success");
        exit();
    } catch (PDOException $e) {
        die("Gagal membuat tugas: " . $e->getMessage());
    }
}

// --- AKSI MENGUMPULKAN TUGAS (SISWA) ---
if ($action == 'submit' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'siswa') {
        die("Akses ditolak.");
    }

    $tugas_id = $_POST['tugas_id'] ?? 0;
    $siswa_id = $_SESSION['user_id'];
    $kelas_id = $_POST['kelas_id'] ?? 0; // Dibutuhkan untuk redirect kembali
    
    // Logika upload file jawaban
    if (isset($_FILES['file_jawaban']) && $_FILES['file_jawaban']['error'] == 0) {
        $target_dir = "../public/uploads/jawaban_siswa/";
        $file_name = time() . '_' . $siswa_id . '_' . basename($_FILES["file_jawaban"]["name"]);
        $target_file = $target_dir . $file_name;
        
        if (move_uploaded_file($_FILES["file_jawaban"]["tmp_name"], $target_file)) {
            try {
                // Cek apakah siswa sudah pernah mengumpulkan sebelumnya, jika ya, update. Jika tidak, insert.
                $sql_check = "SELECT id FROM pengumpulan WHERE tugas_id = ? AND siswa_id = ?";
                $stmt_check = $pdo->prepare($sql_check);
                $stmt_check->execute([$tugas_id, $siswa_id]);
                $existing_submission = $stmt_check->fetch();

                if ($existing_submission) {
                    // Update pengumpulan yang sudah ada
                    $sql = "UPDATE pengumpulan SET nama_file = ?, path_file = ?, dikumpulkan_pada = CURRENT_TIMESTAMP WHERE id = ?";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$file_name, $target_file, $existing_submission['id']]);
                } else {
                    // Buat pengumpulan baru
                    $sql = "INSERT INTO pengumpulan (tugas_id, siswa_id, nama_file, path_file) VALUES (?, ?, ?, ?)";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$tugas_id, $siswa_id, $file_name, $target_file]);
                }
                
                header("Location: ../views/tugas/show.php?id=" . $tugas_id . "&status=submit_success");
                exit();
            } catch (PDOException $e) {
                die("Gagal menyimpan data pengumpulan: " . $e->getMessage());
            }
        }
    } else {
        die("Error saat mengunggah file jawaban.");
    }
}

// --- AKSI MEMBERI NILAI (GURU) ---
if ($action == 'grade' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'guru') {
        die("Akses ditolak.");
    }
    
    $pengumpulan_id = $_POST['pengumpulan_id'] ?? 0;
    $tugas_id = $_POST['tugas_id'] ?? 0; // Dibutuhkan untuk redirect kembali
    $nilai = $_POST['nilai'] ?? null;
    $komentar = $_POST['komentar'] ?? '';

    try {
        $sql = "UPDATE pengumpulan SET nilai = ?, komentar = ? WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$nilai, $komentar, $pengumpulan_id]);
        header("Location: ../views/tugas/show.php?id=" . $tugas_id . "&status=grade_success");
        exit();
    } catch (PDOException $e) {
        die("Gagal memberi nilai: " . $e->getMessage());
    }
}