<?php
require_once __DIR__ . '/app/config/database.php';
require_once __DIR__ . '/app/helpers/auth.php';
require_role('store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Método não permitido.'); }
verify_csrf();
$user = current_user();
$reservationId = (int)($_POST['reservation_id'] ?? 0);
$action = (string)($_POST['action'] ?? '');
if (!in_array($action, ['confirm', 'decline'], true)) { http_response_code(400); exit('Ação inválida.'); }
try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare("SELECT res.id, res.status, sl.id AS listing_id, sl.status AS listing_status
        FROM reservations res
        JOIN store_listings sl ON sl.id = res.listing_id
        JOIN stores s ON s.id = sl.store_id
        WHERE res.id = :rid AND s.user_id = :uid
        FOR UPDATE");
    $stmt->execute(['rid' => $reservationId, 'uid' => $user['id']]);
    $row = $stmt->fetch();
    if (!$row || $row['status'] !== 'pending') {
        $pdo->rollBack(); flash('Solicitação não encontrada ou já foi respondida.', 'warning');
        header('Location: reservas-lojista.php'); exit;
    }
    if ($action === 'confirm') {
        if ($row['listing_status'] !== 'available') {
            $pdo->rollBack(); flash('Este disco não está mais disponível. A solicitação não foi confirmada.', 'warning');
            header('Location: reservas-lojista.php'); exit;
        }
        $updateListing = $pdo->prepare("UPDATE store_listings SET status = 'reserved' WHERE id = :id AND status = 'available'");
        $updateListing->execute(['id' => $row['listing_id']]);
        if ($updateListing->rowCount() !== 1) { throw new RuntimeException('Não foi possível reservar o anúncio.'); }
        $newStatus = 'confirmed';
        $expireOthers = $pdo->prepare("UPDATE reservations SET status = 'expired' WHERE listing_id = :listing AND id <> :current AND status = 'pending'");
        $expireOthers->execute(['listing' => $row['listing_id'], 'current' => $reservationId]);
    } else {
        $newStatus = 'declined';
    }
    $update = $pdo->prepare('UPDATE reservations SET status = :status WHERE id = :id');
    $update->execute(['status' => $newStatus, 'id' => $reservationId]);
    $pdo->commit();
    flash($action === 'confirm' ? 'Reserva confirmada. O anúncio foi marcado como reservado.' : 'Solicitação recusada.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash('Não foi possível atualizar a solicitação. Tente novamente.', 'danger');
}
header('Location: reservas-lojista.php');
exit;
