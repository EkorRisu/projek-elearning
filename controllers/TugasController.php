<?php
// File: controllers/TugasController.php

session_start();
require_once '../config/database.php';

$action = $_GET['action'] ?? '';

switch ($action) {
    // ==========================================================
    // --- AKSI 1: GURU MEMBUAT TUGAS BARU ---
    // ==========================================================
    case 'create':
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'guru') { die("Akses ditolak."); }
            
            $kelas_id = $_POST['kelas_id'] ?? 0;
            $judul = $_POST['judul'] ?? '';
            $deskripsi = $_POST['deskripsi'] ?? '';
            $deadline = $_POST['deadline'] ?? '';

            if (empty($kelas_id) || empty($judul) || empty($deadline)) { die("Judul dan deadline tugas wajib diisi."); }

            $nama_file_baru = null;
            $path_file_baru = null;

            if (isset($_FILES['file_tugas']) && $_FILES['file_tugas']['error'] == 0 && !empty($_FILES['file_tugas']['name'])) {
                $target_dir = "../public/uploads/tugas/";
                $nama_file_baru = time() . '_' . basename($_FILES["file_tugas"]["name"]);
                $path_file_baru = $target_dir . $nama_file_baru;
                
                if (!move_uploaded_file($_FILES["file_tugas"]["tmp_name"], $path_file_baru)) {
                    die("Gagal mengunggah file lampiran.");
                }
            }
            
            try {
                $sql = "INSERT INTO tugas (kelas_id, judul, deskripsi, deadline, nama_file, path_file) VALUES (?, ?, ?, ?, ?, ?)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$kelas_id, $judul, $deskripsi, $deadline, $nama_file_baru, $path_file_baru]);
                header("Location: ../views/kelas/show.php?id=" . $kelas_id . "&status=task_created_success");
                exit();
            } catch (PDOException $e) {
                die("Gagal membuat tugas: " . $e->getMessage());
            }
        }
        break;

    // ==========================================================
    // --- AKSI 2: SISWA MENGUMPULKAN JAWABAN ---
    // ==========================================================
    case 'submit':
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'siswa') { die("Akses ditolak."); }

            $tugas_id = $_POST['tugas_id'] ?? 0;
            $siswa_id = $_SESSION['user_id'];
            $jawaban_teks = $_POST['jawaban_teks'] ?? '';
            
            try {
                $stmt_deadline = $pdo->prepare("SELECT deadline FROM tugas WHERE id = ?");
                $stmt_deadline->execute([$tugas_id]);
                $tugas = $stmt_deadline->fetch();

                if (!$tugas) { die("Tugas tidak ditemukan."); }

                $waktu_sekarang = new DateTime("now", new DateTimeZone('Asia/Jakarta'));
                if ($waktu_sekarang > new DateTime($tugas['deadline'])) {
                    // PERBAIKAN REDIRECT
                    header("Location: ../views/tugas/show.php?id=" . $tugas_id . "&status=deadline_passed");
                    exit();
                }

                $nama_file_baru = null;
                $path_file_baru = null;
                if (isset($_FILES['file_jawaban']) && $_FILES['file_jawaban']['error'] == 0 && !empty($_FILES['file_jawaban']['name'])) {
                    $target_dir = "../public/uploads/jawaban_siswa/";
                    $nama_file_baru = time() . '_' . $siswa_id . '_' . basename($_FILES["file_jawaban"]["name"]);
                    $path_file_baru = $target_dir . $nama_file_baru;
                    if (!move_uploaded_file($_FILES["file_jawaban"]["tmp_name"], $path_file_baru)) {
                        die("Gagal mengunggah file.");
                    }
                }
                
                $stmt_check = $pdo->prepare("SELECT id, nama_file, path_file FROM pengumpulan WHERE tugas_id = ? AND siswa_id = ?");
                $stmt_check->execute([$tugas_id, $siswa_id]);
                $existing = $stmt_check->fetch();
                
                if ($existing) {
                    // Logika hapus file lama jika ada file baru yang diunggah
                    if (!empty($existing['path_file']) && $nama_file_baru !== null && file_exists($existing['path_file'])) {
                        unlink($existing['path_file']);
                    }
                    
                    $nama_file_final = $nama_file_baru ?? $existing['nama_file'];
                    $path_file_final = $path_file_baru ?? $existing['path_file'];
                    $sql = "UPDATE pengumpulan SET jawaban_teks = ?, nama_file = ?, path_file = ?, dikumpulkan_pada = CURRENT_TIMESTAMP WHERE id = ?";
                    $pdo->prepare($sql)->execute([$jawaban_teks, $nama_file_final, $path_file_final, $existing['id']]);
                } else {
                    $sql = "INSERT INTO pengumpulan (tugas_id, siswa_id, jawaban_teks, nama_file, path_file) VALUES (?, ?, ?, ?, ?)";
                    $pdo->prepare($sql)->execute([$tugas_id, $siswa_id, $jawaban_teks, $nama_file_baru, $path_file_baru]);
                }
                
                // PERBAIKAN REDIRECT
                header("Location: ../views/tugas/show.php?id=" . $tugas_id . "&status=submit_success");
                exit();
            } catch (Exception $e) {
                die("Error: " . $e->getMessage());
            }
        }
        break;

    // ==========================================================
    // --- AKSI 3: GURU MEMBERI NILAI & KOMENTAR ---
    // ==========================================================
    case 'grade':
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'guru') { die("Akses ditolak."); }
            
            $pengumpulan_id = $_POST['pengumpulan_id'] ?? 0;
            $tugas_id = $_POST['tugas_id'] ?? 0;
            $nilai = $_POST['nilai'] ?? null;
            $komentar = $_POST['komentar'] ?? '';
            
            try {
                $sql = "UPDATE pengumpulan SET nilai = ?, komentar = ? WHERE id = ?";
                $pdo->prepare($sql)->execute([$nilai, $komentar, $pengumpulan_id]);

                // PERBAIKAN REDIRECT
                header("Location: ../views/tugas/show.php?id=" . $tugas_id . "&status=grade_success");
                exit();
            } catch (PDOException $e) {
                die("Gagal memberi nilai: " . $e->getMessage());
            }
        }
        break;

    // ==========================================================
    // --- AKSI 4: GURU MENGHAPUS TUGAS ---
    // ==========================================================
    case 'delete':
        // ... (Aksi ini sudah benar) ...
        break;

    // ==========================================================
    // --- AKSI 5: SISWA MENGHAPUS JAWABAN ---
    // ==========================================================
    case 'delete_submission':
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'siswa') { die("Akses ditolak."); }

            $pengumpulan_id = $_POST['pengumpulan_id'] ?? 0;
            $tugas_id = $_POST['tugas_id'] ?? 0;
            $siswa_id = $_SESSION['user_id'];
            
            try {
                $stmt_check = $pdo->prepare("SELECT * FROM pengumpulan WHERE id = ? AND siswa_id = ?");
                $stmt_check->execute([$pengumpulan_id, $siswa_id]);
                $submission = $stmt_check->fetch();

                if ($submission) {
                    if (!empty($submission['path_file']) && file_exists($submission['path_file'])) {
                        unlink($submission['path_file']);
                    }
                    
                    $pdo->prepare("DELETE FROM pengumpulan WHERE id = ?")->execute([$pengumpulan_id]);

                    // PERBAIKAN REDIRECT
                    header("Location: ../views/tugas/show.php?id=" . $tugas_id . "&status=submission_deleted");
                    exit();
                } else {
                    die("Akses ditolak atau jawaban tidak ditemukan.");
                }
            } catch (PDOException $e) {
                die("Gagal menghapus jawaban: " . $e->getMessage());
            }
        }
        break;
}