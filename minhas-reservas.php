<?php
require_once __DIR__ . '/app/config/database.php';
require_once __DIR__ . '/app/helpers/auth.php';
require_once __DIR__ . '/app/helpers/layout.php';
require_role('consumer');
$user = current_user();
$stmt = $pdo->prepare("SELECT res.id, res.message, res.status, res.requested_at,
    sl.id AS listing_id, sl.price, sl.media_condition, r.artist, r.title, r.cover_url,
    s.id AS store_id, s.name AS store_name, s.phone
    FROM reservations res
    JOIN store_listings sl ON sl.id = res.listing_id
    JOIN records r ON r.id = sl.record_id
    JOIN stores s ON s.id = sl.store_id
    WHERE res.consumer_id = :uid
    ORDER BY res.requested_at DESC");
$stmt->execute(['uid' => $user['id']]);
$reservations = $stmt->fetchAll();
$labels = ['pending' => 'Aguardando resposta', 'confirmed' => 'Confirmada', 'declined' => 'Recusada', 'cancelled' => 'Cancelada', 'expired' => 'Expirada'];
$classes = ['pending' => 'text-bg-warning', 'confirmed' => 'text-bg-success', 'declined' => 'text-bg-danger', 'cancelled' => 'text-bg-secondary', 'expired' => 'text-bg-secondary'];
page_start('Minhas reservas');
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4"><div><p class="muted small text-uppercase fw-bold mb-1">Acompanhe seus pedidos</p><h1 class="section-title">Minhas reservas</h1><p class="muted mb-0">Veja as respostas das lojas para os discos que você solicitou.</p></div><a class="btn btn-wine" href="index.php#catalogo">Garimpar discos</a></div>
<?php if (!$reservations): ?><div class="panel p-5 text-center"><h3 class="fw-bold">Você ainda não solicitou reservas.</h3><p class="muted">Quando encontrar um disco, envie uma solicitação para a loja.</p><a class="btn btn-wine" href="index.php#catalogo">Explorar catálogo</a></div><?php else: ?>
<div class="d-grid gap-3">
<?php foreach ($reservations as $r): $status = $r['status']; $phone = preg_replace('/\D+/', '', (string)$r['phone']); $phone = $phone !== '' && !str_starts_with($phone, '55') ? '55' . $phone : $phone; ?>
<div class="panel p-3 p-lg-4"><div class="d-flex flex-column flex-md-row gap-3">
<?php if (!empty($r['cover_url'])): ?><img src="<?= e($r['cover_url']) ?>" alt="Capa do disco" style="width:100px;height:100px;object-fit:cover;border-radius:10px" referrerpolicy="no-referrer" onerror="this.style.display='none'"><?php endif; ?>
<div class="flex-grow-1"><div class="d-flex flex-wrap justify-content-between gap-2"><div><div class="muted small text-uppercase"><?= e($r['artist']) ?></div><h2 class="h5 fw-bold mb-1"><?= e($r['title']) ?></h2><div class="muted small"><?= e($r['store_name']) ?> · R$ <?= number_format((float)$r['price'], 2, ',', '.') ?></div></div><span class="badge <?= e($classes[$status] ?? 'text-bg-secondary') ?> align-self-start"><?= e($labels[$status] ?? $status) ?></span></div>
<?php if (!empty($r['message'])): ?><p class="small mt-3 mb-1"><strong>Sua mensagem:</strong> <?= nl2br(e($r['message'])) ?></p><?php endif; ?>
<div class="muted small mt-2">Solicitada em <?= date('d/m/Y H:i', strtotime($r['requested_at'])) ?></div>
<div class="d-flex flex-wrap gap-2 mt-3"><a class="btn btn-sm btn-outline-light" href="loja.php?id=<?= (int)$r['store_id'] ?>">Ver loja</a>
<?php if ($status === 'confirmed' && $phone !== ''): ?><a class="btn btn-sm btn-wine" target="_blank" rel="noopener" href="https://wa.me/<?= e($phone) ?>">Conversar no WhatsApp</a><?php endif; ?>
<?php if (in_array($status, ['pending','confirmed'], true)): ?><form method="post" action="cancelar-reserva.php" onsubmit="return confirm('Deseja cancelar esta solicitação?')"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="reservation_id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-outline-danger">Cancelar solicitação</button></form><?php endif; ?>
</div></div></div></div>
<?php endforeach; ?></div><?php endif; ?>
<?php page_end(); ?>
