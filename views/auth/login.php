<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link rel="stylesheet" href="../../public/css/style.css">
    <style>
        /* Menggunakan CSS yang sama dengan halaman registrasi */
        body { font-family: sans-serif; display: flex; justify-content: center; align-items: center; height: 100vh; background-color: #f4f4f4; }
        .login-container { background: white; padding: 2rem; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); width: 350px; }
        h2 { text-align: center; margin-bottom: 1.5rem; }
        .input-group { margin-bottom: 1rem; }
        .input-group label { display: block; margin-bottom: 5px; }
        .input-group input { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; }
        button { width: 100%; padding: 10px; background-color: #28a745; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; }
        button:hover { background-color: #218838; }
        .message { padding: 10px; margin-bottom: 1rem; border-radius: 4px; text-align: center; }
        .success { background-color: #d4edda; color: #155724; }
        .error { background-color: #f8d7da; color: #721c24; }
        p { text-align: center; margin-top: 1rem;}
    </style>
</head>
<body>
    <div class="login-container">
        <h2>Login ke Akun Anda</h2>

        <?php
        // Menampilkan pesan notifikasi dari URL (jika ada)
        if (isset($_GET['status'])) {
            if ($_GET['status'] == 'register_success') {
                echo '<div class="message success">Registrasi berhasil! Silakan login.</div>';
            } elseif ($_GET['status'] == 'login_failed') {
                echo '<div class="message error">Email atau password salah.</div>';
            } elseif ($_GET['status'] == 'logged_out') {
                echo '<div class="message success">Anda berhasil logout.</div>';
            }
        }
        ?>

        <form action="../../controllers/AuthController.php?action=login" method="POST">
            <div class="input-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required>
            </div>
            <div class="input-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            <button type="submit">Login</button>
        </form>
        <p>Belum punya akun? <a href="register.php">Daftar di sini</a></p>
    </div>
</body>
</html>