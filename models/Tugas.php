<?php
// File: models/Tugas.php

// Fungsi untuk membuat tugas baru
function createTugas($pdo, $kelas_id, $judul, $deskripsi, $deadline)
{
    $sql = "INSERT INTO tugas (kelas_id, judul, deskripsi, deadline) VALUES (?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([$kelas_id, $judul, $deskripsi, $deadline]);
}

// Fungsi untuk mengambil semua tugas dalam satu kelas
function getTugasByKelas($pdo, $kelas_id)
{
    $sql = "SELECT id, judul, deskripsi, deadline FROM tugas WHERE kelas_id = ? ORDER BY deadline DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$kelas_id]);
    return $stmt->fetchAll();
}

// --- Fungsi terkait Pengumpulan Tugas ---

// Fungsi untuk submit/update jawaban siswa
// Di dalam file models/Tugas.php

// Fungsi untuk submit/update jawaban siswa (versi baru)
function submitJawaban($pdo, $tugas_id, $siswa_id, $nama_file, $path_file, $jawaban_teks)
{
    $sql_check = "SELECT id FROM pengumpulan WHERE tugas_id = ? AND siswa_id = ?";
    $stmt_check = $pdo->prepare($sql_check);
    $stmt_check->execute([$tugas_id, $siswa_id]);
    $existing = $stmt_check->fetch();

    if ($existing) {
        // Jika sudah ada, UPDATE
        // Logika ini akan update file jika ada file baru, dan selalu update teks
        $sql = "UPDATE pengumpulan SET nama_file = ?, path_file = ?, jawaban_teks = ?, dikumpulkan_pada = CURRENT_TIMESTAMP WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        return $stmt->execute([$nama_file, $path_file, $jawaban_teks, $existing['id']]);
    } else {
        // Jika belum ada, INSERT
        $sql = "INSERT INTO pengumpulan (tugas_id, siswa_id, nama_file, path_file, jawaban_teks) VALUES (?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        return $stmt->execute([$tugas_id, $siswa_id, $nama_file, $path_file, $jawaban_teks]);
    }
}

// Fungsi untuk memberi nilai dan komentar
function gradeTugas($pdo, $pengumpulan_id, $nilai, $komentar)
{
    $sql = "UPDATE pengumpulan SET nilai = ?, komentar = ? WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([$nilai, $komentar, $pengumpulan_id]);
}
