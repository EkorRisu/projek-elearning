<?php
session_start();
require_once 'config/database.php';
require_once 'models/Kelas.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: views/auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_nama = $_SESSION['user_nama'];
$user_role = $_SESSION['user_role'];

// Logika untuk menghitung jumlah pengguna (hanya jika admin)
$user_counts = [];
if ($user_role == 'admin') {
    $stmt = $pdo->query("SELECT role, COUNT(*) as jumlah FROM users GROUP BY role");
    $results = $stmt->fetchAll();
    foreach ($results as $row) {
        $user_counts[$row['role']] = $row['jumlah'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - E-Learning</title>
    <style>
        :root {
            --primary-color: #007bff;
            --primary-hover: #0056b3;
            --secondary-color: #6c757d;
            --success-color: #28a745;
            --light-bg: #f8f9fa;
            --dark-text: #343a40;
            --light-text: #ffffff;
            --border-color: #dee2e6;
            --shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            background-color: var(--light-bg);
            margin: 0;
            color: var(--dark-text);
        }

        .navbar {
            background-color: var(--dark-text);
            color: var(--light-text);
            padding: 1rem 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .navbar a {
            color: var(--light-text);
            text-decoration: none;
        }

        .navbar .brand {
            font-size: 1.5rem;
            font-weight: bold;
        }

        .container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 1.5rem;
        }

        .card {
            background: #ffffff;
            border-radius: 8px;
            box-shadow: var(--shadow);
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .card h3 {
            margin-top: 0;
            border-bottom: 1px solid var(--border-color);
            padding-bottom: 0.75rem;
            margin-bottom: 1rem;
        }

        .btn {
            display: inline-block;
            padding: 10px 20px;
            background-color: var(--primary-color);
            color: var(--light-text);
            text-decoration: none;
            border-radius: 5px;
            border: none;
            font-size: 1rem;
        }

        .form-join {
            display: flex;
            gap: 10px;
        }

        .dashboard-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1.5rem;
        }

        .class-list {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1rem;
        }

        .class-card {
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 1.5rem;
            display: flex;
            flex-direction: column;
        }

        .class-card h4 {
            margin: 0;
            color: var(--primary-color);
        }

        .class-card p {
            margin: 0.5rem 0 1rem 0;
            color: var(--secondary-text);
            font-size: 0.9rem;
            flex-grow: 1;
        }

        .notification {
            padding: 1rem;
            margin-bottom: 1.5rem;
            border-radius: 5px;
            color: #fff;
            text-align: center;
        }

        .notification.success {
            background-color: #28a745;
        }

        .stat-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background-color: #fff;
            padding: 1.5rem;
            border-radius: 8px;
            box-shadow: var(--shadow);
            text-align: center;
        }

        .stat-card .count {
            font-size: 2.5rem;
            font-weight: bold;
            color: var(--primary-color);
        }

        .stat-card .label {
            font-size: 1rem;
            color: var(--secondary-text);
            margin-top: 0.5rem;
        }

        @media (min-width: 768px) {
            .dashboard-grid {
                grid-template-columns: 1fr 2fr;
            }

            .class-list {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (min-width: 1024px) {
            .class-list {
                grid-template-columns: repeat(3, 1fr);
            }
        }
    </style>
</head>

<body>

    <nav class="navbar">
        <a href="/dashboard.php" class="brand">E-Learning</a>
        <div>
            <span>Halo, <?php echo htmlspecialchars($user_nama); ?> (<?php echo htmlspecialchars($user_role); ?>)</span>
            <a href="controllers/AuthController.php?action=logout" style="margin-left: 1rem; background-color: #555; padding: 0.5rem 1rem; border-radius: 5px;">Logout</a>
        </div>
    </nav>

    <main class="container">
        <div class="welcome-message">
            <h2>Selamat Datang!</h2>
        </div>

        <?php if ($user_role == 'guru'): ?>
            <div class="dashboard-grid">
                <aside>
                    <!-- <div class="card">
                        <h3>Manajemen Kelas</h3>
                        <p>Buat kelas baru untuk memulai pembelajaran.</p>
                        <a href="views/kelas/create.php" class="btn">Buat Kelas Baru</a>
                    </div> -->
                </aside>
                <section>
                    <div class="card">
                        <h3>Daftar Kelas yang Anda Ajar</h3>
                        <?php $daftar_kelas = getKelasByGuru($pdo, $user_id); ?>
                        <?php if ($daftar_kelas): ?>
                            <div class="class-list">
                                <?php foreach ($daftar_kelas as $kelas): ?>
                                    <div class="class-card">
                                        <p style="font-weight: bold; color: var(--secondary-text); margin-bottom: 0.5rem;"><?php echo htmlspecialchars($kelas['nama_mapel'] ?? 'Umum'); ?></p>
                                        <h4><?php echo htmlspecialchars($kelas['nama_kelas']); ?></h4>
                                        <p>Kode Kelas: <strong><?php echo htmlspecialchars($kelas['kode_kelas']); ?></strong></p>
                                        <div class="card-footer">
                                            <a href="views/kelas/show.php?id=<?php echo $kelas['id']; ?>" class="btn">Lihat Detail</a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p>Anda belum membuat kelas.</p>
                        <?php endif; ?>
                    </div>
                </section>
            </div>

        <?php elseif ($user_role == 'siswa'): ?>
            <div class="dashboard-grid">
                <aside>
                    <div class="card">
                        <h3>Gabung Kelas Baru</h3>
                        <p>Masukkan kode kelas dari guru Anda.</p>
                        <form action="controllers/KelasController.php?action=join" method="POST" class="form-join">
                            <input type="text" name="kode_kelas" placeholder="Masukkan Kode Kelas" required>
                            <button type="submit" class="btn">Gabung</button>
                        </form>
                    </div>
                </aside>
                <section>
                    <div class="card">
                        <h3>Daftar Kelas yang Anda Ikuti</h3>
                        <?php $daftar_kelas_diikuti = getJoinedKelasBySiswa($pdo, $user_id); ?>
                        <?php if ($daftar_kelas_diikuti): ?>
                            <div class="class-list">
                                <?php foreach ($daftar_kelas_diikuti as $kelas): ?>
                                    <div class="class-card">
                                        <p style="font-weight: bold; color: var(--secondary-text); margin-bottom: 0.5rem;"><?php echo htmlspecialchars($kelas['nama_mapel'] ?? 'Umum'); ?></p>
                                        <h4><?php echo htmlspecialchars($kelas['nama_kelas']); ?></h4>
                                        <p>Pengajar: <?php echo htmlspecialchars($kelas['nama_guru']); ?></p>
                                        <div class="card-footer">
                                            <a href="views/kelas/show.php?id=<?php echo $kelas['id']; ?>" class="btn">Lihat Detail</a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p>Anda belum bergabung ke kelas manapun.</p>
                        <?php endif; ?>
                    </div>
                </section>
            </div>

        <?php elseif ($user_role == 'admin'): ?>
            <div class="stat-grid">
                <div class="stat-card">
                    <div class="count"><?php echo $user_counts['admin'] ?? 0; ?></div>
                    <div class="label">Admin</div>
                </div>
                <div class="stat-card">
                    <div class="count"><?php echo $user_counts['guru'] ?? 0; ?></div>
                    <div class="label">Guru</div>
                </div>
                <div class="stat-card">
                    <div class="count"><?php echo $user_counts['siswa'] ?? 0; ?></div>
                    <div class="label">Siswa</div>
                </div>
            </div>
            <div class="card">
                <h3>Manajemen Situs</h3>
                <p>Sebagai admin, Anda dapat mengelola seluruh pengguna, kelas, dan mata pelajaran di sistem.</p>
            </div>
            <div class="dashboard-grid" style="grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));">
                <div class="card">
                    <h3>Manajemen Pengguna</h3>
                    <p>Tambah, edit, atau hapus data guru dan siswa.</p>
                    <a href="/views/admin/manage_users.php" class="btn">Kelola Pengguna</a>
                </div>
                <div class="card">
                    <h3>Manajemen Kelas & Mapel</h3>
                    <p>Lihat semua kelas yang ada dan kelola mata pelajaran.</p>
                    <a href="/views/admin/manage_kelas.php" class="btn">Kelola Kelas</a>
                </div>
            </div>
        <?php endif; ?>
    </main>
</body>

</html>