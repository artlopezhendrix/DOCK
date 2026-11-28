<?php
require_once __DIR__ . '/app/config/database.php';
require_once __DIR__ . '/app/helpers/auth.php';
require_once __DIR__ . '/app/helpers/layout.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $stmt = $pdo->prepare('SELECT id,name,email,password_hash,role FROM users WHERE email=:email LIMIT 1');
    $stmt->execute(['email'=>$email]);
    $user = $stmt->fetch();
    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id'=>(int)$user['id'],'name'=>$user['name'],'email'=>$user['email'],'role'=>$user['role']];
        header('Location: '.($user['role']==='store' ? 'painel-lojista.php' : 'index.php'));
        exit;
    }
    $error = 'E-mail ou senha incorretos.';
}
page_start('Entrar');
?>
<div class="row justify-content-center"><div class="col-lg-5"><div class="panel p-4 p-lg-5">
<h1 class="section-title mb-2">Bem-vindo de volta.</h1><p class="muted mb-4">Acesse sua conta DOCK.</p>
<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<div class="mb-3"><label class="form-label">E-mail</label><input class="form-control" type="email" name="email" required></div>
<div class="mb-4"><label class="form-label">Senha</label><input class="form-control" type="password" name="password" required></div>
<button class="btn btn-wine btn-lg w-100">Entrar</button></form>
<p class="muted mt-4 mb-0">Ainda não tem conta? <a href="cadastro.php">Cadastre-se</a></p>
</div></div></div>
<?php page_end(); ?>
