<?php
session_start();
require_once '../config/database.php';

// Pastikan hanya siswa yang login yang bisa mengakses
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'siswa') {
    http_response_code(403);
    echo json_encode(['error' => 'Akses ditolak.']);
    exit();
}

// Ambil parameter dari request JavaScript
$kelas_id = $_GET['kelas_id'] ?? 0;
$last_task_id = $_GET['last_task_id'] ?? 0;
$last_material_id = $_GET['last_material_id'] ?? 0; // BARU: Ambil ID materi terakhir
$user_id = $_SESSION['user_id'];

// Keamanan: Verifikasi lagi apakah siswa ini benar-benar anggota kelas
$stmt_check = $pdo->prepare("SELECT id FROM kelas_siswa WHERE kelas_id = ? AND siswa_id = ?");
$stmt_check->execute([$kelas_id, $user_id]);
if (!$stmt_check->fetch()) {
    http_response_code(403);
    echo json_encode(['error' => 'Anda bukan anggota kelas ini.']);
    exit();
}

// Query 1: Hitung jumlah tugas baru
$stmt_tugas = $pdo->prepare("SELECT COUNT(*) as count FROM tugas WHERE kelas_id = ? AND id > ?");
$stmt_tugas->execute([$kelas_id, $last_task_id]);
$result_tugas = $stmt_tugas->fetch(PDO::FETCH_ASSOC);

// BARU: Query 2: Hitung jumlah materi baru
$stmt_materi = $pdo->prepare("SELECT COUNT(*) as count FROM materi WHERE kelas_id = ? AND id > ?");
$stmt_materi->execute([$kelas_id, $last_material_id]);
$result_materi = $stmt_materi->fetch(PDO::FETCH_ASSOC);

// Kirim response dalam format JSON yang berisi kedua hasil
header('Content-Type: application/json');
echo json_encode([
    'new_task_count' => (int)$result_tugas['count'],
    'new_material_count' => (int)$result_materi['count'] // BARU: Kirim hasil hitungan materi
]);