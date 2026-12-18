<?php
/**
 * Login / logout session.
 * Login menerima email + password; arah redirect menyesuaikan role.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

// Jika sudah login, langsung ke dashboard masing-masing
if (current_user()) {
    redirect(current_user()['role'] === 'admin' ? url('admin/index.php') : url('absensi/index.php'));
}

$errors = [];
$email  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $errors[] = 'Email dan password wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Format email tidak valid.';
    } else {
        $stmt = db()->prepare('SELECT * FROM karyawan WHERE email = ? LIMIT 1');
        $stmt->execute([strtolower($email)]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            $errors[] = 'Email atau password salah.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id'     => (int) $user['id'],
                'nik'    => $user['nik'],
                'nama'   => $user['nama'],
                'email'  => $user['email'],
                'role'   => $user['role'],
            ];
            flash('Selamat datang, ' . $user['nama'] . '!', 'success');
            redirect($user['role'] === 'admin' ? url('admin/index.php') : url('absensi/index.php'));
        }
    }
}

$pageTitle  = 'Login';
$activePage = 'login';
require __DIR__ . '/../includes/header.php';
?>
<div class="auth-wrap">
    <div class="card">
        <h1 class="auth-title">Login <?= e(APP_NAME) ?></h1>
        <p class="auth-sub muted">Masuk dengan email dan password Anda.</p>

        <?php if ($errors): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('auth/login.php')) ?>">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="email">Email</label>
                <input class="input" type="email" id="email" name="email"
                       value="<?= e($email) ?>" autocomplete="email" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input class="input" type="password" id="password" name="password"
                       autocomplete="current-password" required>
            </div>
            <button class="btn btn-primary btn-block" type="submit">Login</button>
        </form>

        <p class="auth-foot">Belum punya akun? <a href="<?= e(url('auth/register.php')) ?>">Register di sini</a></p>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
