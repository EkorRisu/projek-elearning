<?php
// File: models/Kelas.php

/**
 * Membuat kelas baru di database.
 * Digunakan oleh guru.
 * DIPERBARUI: Menambahkan parameter $mapel_id.
 */
function createKelas($pdo, $nama_kelas, $kode_kelas, $guru_id, $mapel_id) {
    // DIPERBARUI: Query sekarang menyertakan mapel_id
    $sql = "INSERT INTO kelas (nama_kelas, kode_kelas, guru_id, mapel_id) VALUES (?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    // DIPERBARUI: $mapel_id ditambahkan ke execute
    return $stmt->execute([$nama_kelas, $kode_kelas, $guru_id, $mapel_id]);
}

/**
 * Mengambil semua kelas yang diajar oleh seorang guru.
 * Digunakan di dashboard guru.
 * DIPERBARUI: Menambahkan LEFT JOIN untuk mengambil nama mapel.
 */
function getKelasByGuru($pdo, $guru_id) {
    // DIPERBARUI: Query sekarang mengambil nama_mapel
    $sql = "SELECT k.id, k.nama_kelas, k.kode_kelas, m.nama_mapel 
            FROM kelas k
            LEFT JOIN mapel m ON k.mapel_id = m.id
            WHERE k.guru_id = ? 
            ORDER BY k.id DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$guru_id]);
    return $stmt->fetchAll();
}

/**
 * Mengambil semua kelas yang diikuti oleh seorang siswa.
 * Digunakan di dashboard siswa.
 * DIPERBARUI: Menambahkan LEFT JOIN untuk mengambil nama mapel.
 */
function getJoinedKelasBySiswa($pdo, $siswa_id) {
    // DIPERBARUI: Query sekarang mengambil nama_mapel
    $sql = "SELECT k.id, k.nama_kelas, u.nama AS nama_guru, m.nama_mapel
            FROM kelas_siswa ks
            JOIN kelas k ON ks.kelas_id = k.id
            JOIN users u ON k.guru_id = u.id
            LEFT JOIN mapel m ON k.mapel_id = m.id
            WHERE ks.siswa_id = ?
            ORDER BY k.id DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$siswa_id]);
    return $stmt->fetchAll();
}

/**
 * Mencari sebuah kelas berdasarkan kode uniknya.
 * (Fungsi ini sudah benar, tidak perlu diubah)
 */
function getKelasByKode($pdo, $kode_kelas) {
    $sql = "SELECT id FROM kelas WHERE kode_kelas = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$kode_kelas]);
    return $stmt->fetch();
}

/**
 * Mengecek apakah seorang siswa sudah terdaftar di sebuah kelas.
 * (Fungsi ini sudah benar, tidak perlu diubah)
 */
function isSiswaEnrolled($pdo, $kelas_id, $siswa_id) {
    $sql = "SELECT id FROM kelas_siswa WHERE kelas_id = ? AND siswa_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$kelas_id, $siswa_id]);
    return $stmt->fetch() !== false;
}

/**
 * Mendaftarkan siswa ke dalam kelas.
 * (Fungsi ini sudah benar, tidak perlu diubah)
 */
function enrollSiswa($pdo, $kelas_id, $siswa_id) {
    $sql = "INSERT INTO kelas_siswa (kelas_id, siswa_id) VALUES (?, ?)";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([$kelas_id, $siswa_id]);
}