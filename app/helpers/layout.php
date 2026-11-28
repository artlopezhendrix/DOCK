<?php
function page_start(string $title): void {
    $user = current_user();
    $flash = take_flash();
    ?>
<!doctype html>
<html lang="pt-br">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | DOCK</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root{--bg:#101014;--panel:#19191f;--panel2:#202027;--wine:#9d263d;--wine2:#c43b54;--muted:#a8a5ad}
body{background:radial-gradient(circle at 80% 0%,#32151e 0,transparent 32%),var(--bg);color:#f5f2f3;font-family:Montserrat, sans-serif;min-height:100vh}
.navbar{background:#111115eF;border-bottom:1px solid #ffffff14}
.navbar-brand{font-weight:800;letter-spacing:3px;color:#fff!important}
.nav-link{color:#d7d1d4!important}
.nav-link:hover{color:#fff!important}
.container{max-width:1180px}
.panel,.card-dock{background:var(--panel);border:1px solid #ffffff12;border-radius:18px}
.card-dock{height:100%;overflow:hidden}
.muted{color:var(--muted)}
.btn-wine{background:var(--wine);border:1px solid var(--wine);color:#fff;font-weight:700}
.btn-wine:hover{background:var(--wine2);border-color:var(--wine2);color:#fff}
.btn-outline-light{border-color:#ffffff35}
.form-control,.form-select{background:#111116;border:1px solid #ffffff25;color:#fff}
.form-control:focus,.form-select:focus{background:#111116;color:#fff;border-color:var(--wine2);box-shadow:0 0 0 .2rem #9d263d35}
.form-control::placeholder{color:#827d85}
.table{--bs-table-bg:transparent;--bs-table-color:#eee;--bs-table-border-color:#ffffff18}
.badge-status{background:#3a2930;color:#f3b5c0}
.cover{width:64px;height:64px;object-fit:cover;border-radius:9px;background:#29252b}
.section-title{font-weight:800;letter-spacing:-.5px}
a{color:#e68b9a}
a:hover{color:#ffc1cb}
</style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark mb-4">
<div class="container">
<a class="navbar-brand" href="index.php">DOCK</a>
<button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav"><span class="navbar-toggler-icon"></span></button>
<div class="collapse navbar-collapse" id="nav">
<div class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
<a class="nav-link" href="index.php">Início</a>
<?php if ($user && ($user['role'] ?? '') === 'consumer'): ?>
<a class="nav-link" href="minhas-reservas.php">Minhas reservas</a>
<?php endif; ?>
<?php if ($user && ($user['role'] ?? '') === 'store'): ?>
<a class="nav-link" href="painel-lojista.php">Painel da loja</a>
<a class="nav-link" href="reservas-lojista.php">Reservas recebidas</a>
<a class="nav-link" href="catalogo.php">Meu catálogo</a>
<?php endif; ?>
<?php if ($user): ?>
<span class="nav-link small"><?= e($user['name'] ?? 'Usuário') ?></span>
<a class="btn btn-sm btn-outline-light ms-lg-2" href="logout.php">Sair</a>
<?php else: ?>
<a class="nav-link" href="login.php">Entrar</a>
<a class="btn btn-sm btn-wine ms-lg-2" href="cadastro.php">Criar conta</a>
<?php endif; ?>
</div>
</div>
</div>
</nav>
<main class="container pb-5">
<?php if ($flash): ?>
<div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
<?php endif; ?>
<?php
}
function page_end(): void {
?>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body></html>
<?php
}
