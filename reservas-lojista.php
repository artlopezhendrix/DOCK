<?php
require_once __DIR__ . '/app/config/database.php';
require_once __DIR__ . '/app/helpers/auth.php';
require_once __DIR__ . '/app/helpers/layout.php';
require_role('store');
$user = current_user();
$storeStmt = $pdo->prepare('SELECT id, name FROM stores WHERE user_id = :uid LIMIT 1');
$storeStmt->execute(['uid' => $user['id']]);
$store = $storeStmt->fetch();
if (!$store) { http_response_code(404); exit('Perfil de loja não encontrado.'); }
$stmt = $pdo->prepare("SELECT res.id, res.message, res.status, res.requested_at,
    sl.id AS listing_id, sl.price, r.artist, r.title, r.cover_url,
    u.name AS consumer_name, u.email AS consumer_email
    FROM reservations res
    JOIN store_listings sl ON sl.id = res.listing_id
    JOIN records r ON r.id = sl.record_id
    JOIN users u ON u.id = res.consumer_id
    WHERE sl.store_id = :store_id
    ORDER BY CASE res.status WHEN 'pending' THEN 0 WHEN 'confirmed' THEN 1 ELSE 2 END, res.requested_at DESC");
$stmt->execute(['store_id' => $store['id']]);
$reservations = $stmt->fetchAll();
$labels = ['pending' => 'Pendente', 'confirmed' => 'Confirmada', 'declined' => 'Recusada', 'cancelled' => 'Cancelada', 'expired' => 'Expirada'];
$classes = ['pending' => 'text-bg-warning', 'confirmed' => 'text-bg-success', 'declined' => 'text-bg-danger', 'cancelled' => 'text-bg-secondary', 'expired' => 'text-bg-secondary'];
$pendingCount = count(array_filter($reservations, fn($r) => $r['status'] === 'pending'));
page_start('Reservas recebidas');
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4"><div><p class="muted small text-uppercase fw-bold mb-1">Área do lojista</p><h1 class="section-title">Reservas recebidas</h1><p class="muted mb-0">Gerencie os pedidos de reserva dos seus discos.</p></div><a class="btn btn-outline-light" href="painel-lojista.php">Voltar ao painel</a></div>
<div class="row g-3 mb-4"><div class="col-sm-6"><div class="panel p-3"><div class="muted small">Solicitações pendentes</div><div class="display-5 fw-bold"><?= $pendingCount ?></div></div></div><div class="col-sm-6"><div class="panel p-3"><div class="muted small">Total de solicitações</div><div class="display-5 fw-bold"><?= count($reservations) ?></div></div></div></div>
<?php if (!$reservations): ?><div class="panel p-5 text-center"><h3 class="fw-bold">Nenhuma solicitação por enquanto.</h3><p class="muted mb-0">Quando um consumidor solicitar um disco da sua loja, o pedido aparecerá aqui.</p></div><?php else: ?>
<div class="d-grid gap-3">
<?php foreach ($reservations as $r): $status = $r['status']; ?>
<div class="panel p-3 p-lg-4"><div class="d-flex flex-column flex-md-row gap-3">
<?php if (!empty($r['cover_url'])): ?><img src="<?= e($r['cover_url']) ?>" alt="Capa do disco" style="width:100px;height:100px;object-fit:cover;border-radius:10px" referrerpolicy="no-referrer" onerror="this.style.display='none'"><?php endif; ?>
<div class="flex-grow-1"><div class="d-flex flex-wrap justify-content-between gap-2"><div><div class="muted small text-uppercase"><?= e($r['artist']) ?></div><h2 class="h5 fw-bold mb-1"><?= e($r['title']) ?></h2><div class="muted small">R$ <?= number_format((float)$r['price'], 2, ',', '.') ?></div></div><span class="badge <?= e($classes[$status] ?? 'text-bg-secondary') ?> align-self-start"><?= e($labels[$status] ?? $status) ?></span></div>
<div class="mt-3"><strong>Interessado:</strong> <?= e($r['consumer_name']) ?> <span class="muted small">· <?= e($r['consumer_email']) ?></span></div>
<?php if (!empty($r['message'])): ?><p class="mt-2 mb-1"><strong>Mensagem:</strong><br><?= nl2br(e($r['message'])) ?></p><?php endif; ?>
<div class="muted small mt-2">Solicitada em <?= date('d/m/Y H:i', strtotime($r['requested_at'])) ?></div>
<?php if ($status === 'pending'): ?><form method="post" action="reserva-acao.php" class="d-flex flex-wrap gap-2 mt-3"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="reservation_id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-wine" name="action" value="confirm">Confirmar reserva</button><button class="btn btn-sm btn-outline-danger" name="action" value="decline" onclick="return confirm('Recusar esta solicitação?')">Recusar</button></form><?php endif; ?>
</div></div></div>
<?php endforeach; ?></div><?php endif; ?>
<?php page_end(); ?>
