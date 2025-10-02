<?php
// Mulai session untuk mengecek status login
session_start();

// Cek apakah pengguna sudah login untuk menampilkan tombol yang sesuai
$is_logged_in = isset($_SESSION['user_id']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Selamat Datang di E-Learning SMKN 21 Jakarta</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        /* CSS untuk tampilan halaman utama */
        body {
            font-family: 'Poppins', sans-serif;
            margin: 0;
            background-color: #f0f2f5;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            text-align: center;
            color: #333;
        }

        .container {
            max-width: 600px;
            padding: 40px 50px;
            background-color: white;
            border-radius: 12px;
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.1);
            transform: translateY(20px);
            opacity: 0;
            animation: float-up 0.8s ease-out forwards;
        }

        @keyframes float-up {
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        h1 {
            font-size: 2.5rem;
            color: #1a237e; /* Warna biru tua yang elegan */
            margin-bottom: 1rem;
            font-weight: 700;
        }

        p {
            font-size: 1.1rem;
            color: #555;
            margin-bottom: 2.5rem;
            line-height: 1.6;
        }
        
        .btn-container {
            display: flex;
            gap: 15px;
            justify-content: center;
        }

        .btn {
            font-family: 'Poppins', sans-serif;
            text-decoration: none;
            color: white;
            background-color: #007bff;
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: 500;
            font-size: 1rem;
            transition: all 0.3s ease;
            box-shadow: 0 4px 6px rgba(0, 123, 255, 0.2);
        }
        
        .btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 12px rgba(0, 123, 255, 0.3);
        }
        
        .btn-secondary {
            background-color: #6c757d;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .btn-secondary:hover {
            background-color: #5a6268;
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.2);
        }
    </style>
</head>
<body>

    <div class="container">
        <h1>E-Learning SMKN 21 Jakarta</h1>
        <p>Platform pembelajaran daring untuk mendukung kegiatan belajar mengajar. Silakan masuk untuk mengakses kelas, materi, dan tugas Anda.</p>
        
        <div class="btn-container">
            <?php if ($is_logged_in): ?>
                <a href="dashboard.php" class="btn">Masuk ke Dashboard</a>
            <?php else: ?>
                <a href="views/auth/login.php" class="btn">Login</a>
                <a href="views/auth/register.php" class="btn btn-secondary">Daftar</a>
            <?php endif; ?>
        </div>
    </div>

</body>
</html>