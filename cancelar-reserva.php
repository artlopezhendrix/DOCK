<?php
require_once __DIR__ . '/app/config/database.php';
require_once __DIR__ . '/app/helpers/auth.php';
require_role('consumer');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Método não permitido.'); }
verify_csrf();
$user = current_user();
$reservationId = (int)($_POST['reservation_id'] ?? 0);
try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('SELECT id, listing_id, status FROM reservations WHERE id = :id AND consumer_id = :uid FOR UPDATE');
    $stmt->execute(['id' => $reservationId, 'uid' => $user['id']]);
    $reservation = $stmt->fetch();
    if (!$reservation || !in_array($reservation['status'], ['pending', 'confirmed'], true)) {
        $pdo->rollBack(); flash('Esta solicitação não pode mais ser cancelada.', 'warning');
        header('Location: minhas-reservas.php'); exit;
    }
    if ($reservation['status'] === 'confirmed') {
        $release = $pdo->prepare("UPDATE store_listings SET status = 'available' WHERE id = :id AND status = 'reserved'");
        $release->execute(['id' => $reservation['listing_id']]);
    }
    $update = $pdo->prepare("UPDATE reservations SET status = 'cancelled' WHERE id = :id");
    $update->execute(['id' => $reservationId]);
    $pdo->commit();
    flash('Solicitação cancelada.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash('Não foi possível cancelar a solicitação. Tente novamente.', 'danger');
}
header('Location: minhas-reservas.php');
exit;
