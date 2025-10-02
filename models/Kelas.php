<?php
// File: models/Kelas.php

/**
 * Membuat kelas baru di database.
 * Digunakan oleh guru.
 */
function createKelas($pdo, $nama_kelas, $kode_kelas, $guru_id) {
    $sql = "INSERT INTO kelas (nama_kelas, kode_kelas, guru_id) VALUES (?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([$nama_kelas, $kode_kelas, $guru_id]);
}

/**
 * Mengambil semua kelas yang diajar oleh seorang guru.
 * Digunakan di dashboard guru.
 */
function getKelasByGuru($pdo, $guru_id) {
    $sql = "SELECT id, nama_kelas, kode_kelas FROM kelas WHERE guru_id = ? ORDER BY id DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$guru_id]);
    return $stmt->fetchAll();
}

/**
 * Mengambil semua kelas yang diikuti oleh seorang siswa.
 * Digunakan di dashboard siswa.
 */
function getJoinedKelasBySiswa($pdo, $siswa_id) {
    $sql = "SELECT k.id, k.nama_kelas, u.nama AS nama_guru
            FROM kelas_siswa ks
            JOIN kelas k ON ks.kelas_id = k.id
            JOIN users u ON k.guru_id = u.id
            WHERE ks.siswa_id = ?
            ORDER BY k.id DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$siswa_id]);
    return $stmt->fetchAll();
}

/**
 * Mencari sebuah kelas berdasarkan kode uniknya.
 * Digunakan saat siswa mencoba bergabung ke kelas.
 */
function getKelasByKode($pdo, $kode_kelas) {
    $sql = "SELECT id FROM kelas WHERE kode_kelas = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$kode_kelas]);
    return $stmt->fetch();
}

/**
 * Mengecek apakah seorang siswa sudah terdaftar di sebuah kelas.
 * Mencegah data duplikat saat siswa bergabung.
 */
function isSiswaEnrolled($pdo, $kelas_id, $siswa_id) {
    $sql = "SELECT id FROM kelas_siswa WHERE kelas_id = ? AND siswa_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$kelas_id, $siswa_id]);
    return $stmt->fetch() !== false;
}

/**
 * Mendaftarkan siswa ke dalam kelas (memasukkan data ke tabel kelas_siswa).
 */
function enrollSiswa($pdo, $kelas_id, $siswa_id) {
    $sql = "INSERT INTO kelas_siswa (kelas_id, siswa_id) VALUES (?, ?)";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([$kelas_id, $siswa_id]);
}