<?php
require_once __DIR__ . '/app/config/database.php';
require_once __DIR__ . '/app/helpers/auth.php';
require_once __DIR__ . '/app/helpers/layout.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'consumer';
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8 || !in_array($role, ['consumer','store'], true)) {
        $error = 'Confira os campos. A senha precisa ter pelo menos 8 caracteres.';
    } else {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('INSERT INTO users (name,email,password_hash,role) VALUES (:name,:email,:hash,:role)');
            $stmt->execute(['name'=>$name,'email'=>$email,'hash'=>password_hash($password,PASSWORD_DEFAULT),'role'=>$role]);
            $userId = (int)$pdo->lastInsertId();
            if ($role === 'store') {
                $stmt = $pdo->prepare('INSERT INTO stores (user_id,name) VALUES (:user_id,:name)');
                $stmt->execute(['user_id'=>$userId,'name'=>$name]);
            }
            $pdo->commit();
            $_SESSION['user'] = ['id'=>$userId,'name'=>$name,'email'=>$email,'role'=>$role];
            header('Location: '.($role === 'store' ? 'painel-lojista.php' : 'index.php'));
            exit;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = 'Este e-mail já pode estar cadastrado. Tente entrar ou use outro e-mail.';
        }
    }
}
page_start('Criar conta');
?>
<div class="row justify-content-center"><div class="col-lg-6"><div class="panel p-4 p-lg-5">
<h1 class="section-title mb-2">Entre para o DOCK.</h1><p class="muted mb-4">Crie uma conta de consumidor ou lojista.</p>
<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<form method="post">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<div class="mb-3"><label class="form-label">Nome</label><input class="form-control" name="name" required value="<?= e($_POST['name'] ?? '') ?>"></div>
<div class="mb-3"><label class="form-label">E-mail</label><input class="form-control" type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>"></div>
<div class="mb-3"><label class="form-label">Senha</label><input class="form-control" type="password" name="password" minlength="8" required><div class="form-text text-secondary">Mínimo de 8 caracteres.</div></div>
<div class="mb-4"><label class="form-label">Tipo de conta</label><select class="form-select" name="role"><option value="consumer">Quero descobrir discos</option><option value="store">Sou lojista</option></select></div>
<button class="btn btn-wine btn-lg w-100">Criar conta</button>
</form><p class="muted mt-4 mb-0">Já tem conta? <a href="login.php">Entrar</a></p>
</div></div></div>
<?php page_end(); ?>
