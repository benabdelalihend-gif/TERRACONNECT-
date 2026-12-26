<?php
require_once __DIR__ . '/includes/bootstrap.php';
$office = ($_GET['office'] ?? '') === 'admin' ? 'admin' : 'front';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    if (($_POST['action'] ?? '') === 'logout') {
        $_SESSION = [];
        session_regenerate_id(true);
        redirect('login.php');
    }
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $accounts = [
        'agriculteur' => ['front', getenv('FARMER_PASSWORD_HASH') ?: '$2y$12$JfrFp235B47lHwYzNa66k.8wNunxJ53j9glt/s9SgZAcNWZnJ7Nla'],
        'admin' => ['admin', getenv('ADMIN_PASSWORD_HASH') ?: '$2y$12$bVDxCwknxG7vdmgRfX9dFOCyJ19skAYuayhyzwzianoglf2vwD/ka'],
    ];
    if (is_string($username) && is_string($password) && isset($accounts[$username]) && password_verify($password, $accounts[$username][1])) {
        session_regenerate_id(true);
        $_SESSION = ['role' => $accounts[$username][0]];
        redirect($_SESSION['role'] === 'admin' && $office === 'admin' ? 'admin.php' : 'index.php');
    }
    $error = 'Identifiant ou mot de passe incorrect.';
}
?>
<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Connexion | TerraConnect</title><link rel="stylesheet" href="style.css">    <script src="js/accent.js"></script>
</head>
<body class="login-page"><main class="card login-card"><div class="card-header"><h1>TerraConnect</h1><p>Connexion à votre espace</p></div>
<form method="post" class="form-grid" data-validate novalidate>
<input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
<label>Identifiant<input name="username" autocomplete="username" required></label>
<label>Mot de passe<input name="password" type="password" autocomplete="current-password" required></label>
<?php if ($error): ?><p class="error-text" role="alert"><?= e($error) ?></p><?php endif; ?>
<button class="btn-primary">Se connecter</button></form><p class="muted login-note">Comptes de démonstration : voir le README. Application locale.</p></main><script src="script.js"></script></body></html>
