<?php
require_once __DIR__ . '/app/config/database.php';
require_once __DIR__ . '/app/helpers/auth.php';
require_once __DIR__ . '/app/helpers/layout.php';
require_role('store');
$user = current_user();
$stmt = $pdo->prepare('SELECT * FROM stores WHERE user_id=:id LIMIT 1');
$stmt->execute(['id'=>$user['id']]);
$store = $stmt->fetch();
if (!$store) { exit('Perfil de loja não encontrado.'); }
$stmt = $pdo->prepare("SELECT COUNT(*) FROM store_listings WHERE store_id=:id");
$stmt->execute(['id'=>$store['id']]); $total = (int)$stmt->fetchColumn();
$stmt = $pdo->prepare("SELECT COUNT(*) FROM store_listings WHERE store_id=:id AND status='available'");
$stmt->execute(['id'=>$store['id']]); $available = (int)$stmt->fetchColumn();
page_start('Painel do lojista');
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
<div><p class="muted text-uppercase small fw-bold mb-1">Área do lojista</p><h1 class="section-title mb-1"><?= e($store['name']) ?></h1><p class="muted mb-0">Gerencie sua presença e os discos publicados no DOCK.</p></div>
<a class="btn btn-wine" href="editar-loja.php">Editar perfil da loja</a>
</div>
<div class="row g-3 mb-4">
<div class="col-md-6"><div class="panel p-4"><div class="muted small">Discos cadastrados</div><div class="display-5 fw-bold"><?= $total ?></div></div></div>
<div class="col-md-6"><div class="panel p-4"><div class="muted small">Anúncios disponíveis</div><div class="display-5 fw-bold"><?= $available ?></div></div></div>
</div>
<div class="row g-3">
<div class="col-md-6"><a href="catalogo.php" class="text-decoration-none"><div class="panel p-4 h-100"><h3 class="fw-bold">Meu catálogo</h3><p class="muted mb-0">Adicione discos, altere preços e atualize a disponibilidade.</p></div></a></div>
<div class="col-md-6"><a href="loja.php?id=<?= (int)$store['id'] ?>" class="text-decoration-none"><div class="panel p-4 h-100"><h3 class="fw-bold">Visualizar minha loja</h3><p class="muted mb-0">Veja como seu perfil aparece para os visitantes.</p></div></a></div>
<div class="col-md-6"><a href="reservas-lojista.php" class="text-decoration-none"><div class="panel p-4 h-100"><h3 class="fw-bold">Reservas recebidas</h3><p class="muted mb-0">Veja solicitações, confirme ou recuse reservas de discos.</p></div></a></div>
<div class="col-md-6"><a href="demanda-lojista.php" class="text-decoration-none"><div class="panel p-4 h-100"><h3 class="fw-bold">Demanda dos consumidores</h3><p class="muted mb-0">Veja quais discos estão sendo procurados nas wishlists do DOCK.</p></div></a></div>
</div>
<?php page_end(); ?>
