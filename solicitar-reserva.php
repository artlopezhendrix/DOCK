<?php
require_once __DIR__ . '/app/config/database.php';
require_once __DIR__ . '/app/helpers/auth.php';
require_once __DIR__ . '/app/helpers/layout.php';
require_role('consumer');
$user = current_user();
$listingId = (int)($_GET['id'] ?? $_POST['listing_id'] ?? 0);

$stmt = $pdo->prepare("SELECT sl.id AS listing_id, sl.price, sl.media_condition, sl.edition,
    r.artist, r.title, r.release_year, r.cover_url, s.id AS store_id, s.name AS store_name,
    s.phone, s.city, s.state
    FROM store_listings sl
    JOIN records r ON r.id = sl.record_id
    JOIN stores s ON s.id = sl.store_id
    WHERE sl.id = :id AND sl.status = 'available' LIMIT 1");
$stmt->execute(['id' => $listingId]);
$item = $stmt->fetch();
if (!$item) { http_response_code(404); exit('Este anúncio não está disponível para reserva.'); }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $message = trim((string)($_POST['message'] ?? ''));
    if (mb_strlen($message) > 1000) {
        $error = 'A mensagem deve ter no máximo 1.000 caracteres.';
    } else {
        $check = $pdo->prepare("SELECT id FROM reservations WHERE listing_id = :listing AND consumer_id = :consumer AND status IN ('pending','confirmed') LIMIT 1");
        $check->execute(['listing' => $listingId, 'consumer' => $user['id']]);
        if ($check->fetch()) {
            flash('Você já possui uma solicitação ativa para este disco.', 'warning');
            header('Location: minhas-reservas.php'); exit;
        }
        $insert = $pdo->prepare("INSERT INTO reservations (listing_id, consumer_id, message, status)
            VALUES (:listing, :consumer, :message, 'pending')");
        $insert->execute(['listing' => $listingId, 'consumer' => $user['id'], 'message' => $message]);
        flash('Solicitação enviada! A loja poderá confirmar ou recusar sua reserva.');
        header('Location: minhas-reservas.php'); exit;
    }
}

page_start('Solicitar reserva');
?>
<div class="mb-4"><p class="muted small text-uppercase fw-bold mb-1">Garimpo DOCK</p><h1 class="section-title">Solicitar reserva</h1><p class="muted">Envie seu interesse. A reserva só estará confirmada depois da resposta da loja.</p></div>
<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<div class="panel p-4 p-lg-5" style="max-width:760px">
    <div class="d-flex gap-3 align-items-start mb-4">
        <?php if (!empty($item['cover_url'])): ?><img src="<?= e($item['cover_url']) ?>" alt="Capa do disco" style="width:112px;height:112px;object-fit:cover;border-radius:12px" referrerpolicy="no-referrer" onerror="this.style.display='none'"><?php endif; ?>
        <div><div class="muted small text-uppercase"><?= e($item['artist']) ?></div><h2 class="h4 fw-bold mb-1"><?= e($item['title']) ?></h2><div class="muted small"><?= e($item['store_name']) ?> · <?= e(trim(($item['city'] ?? '') . ' / ' . ($item['state'] ?? ''), ' /')) ?></div><div class="fs-5 fw-bold mt-2">R$ <?= number_format((float)$item['price'], 2, ',', '.') ?></div></div>
    </div>
    <form method="post">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="listing_id" value="<?= (int)$item['listing_id'] ?>">
        <label for="message" class="form-label fw-semibold">Mensagem para a loja <span class="muted fw-normal">(opcional)</span></label>
        <textarea class="form-control mb-3" id="message" name="message" rows="4" maxlength="1000" placeholder="Ex.: Tenho interesse no disco. Gostaria de combinar a retirada."></textarea>
        <div class="muted small mb-3">O DOCK não processa pagamentos. Combine pagamento e retirada diretamente com a loja após a confirmação.</div>
        <div class="d-flex flex-wrap gap-2 justify-content-end"><a class="btn btn-outline-light" href="loja.php?id=<?= (int)$item['store_id'] ?>">Voltar à loja</a><button class="btn btn-wine" type="submit">Enviar solicitação</button></div>
    </form>
</div>
<?php page_end(); ?>
