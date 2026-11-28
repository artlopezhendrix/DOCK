<?php
require_once __DIR__ . '/app/config/database.php';
require_once __DIR__ . '/app/helpers/auth.php';
require_role('store');
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit('Método não permitido.');}
verify_csrf();
$user=current_user();
$stmt=$pdo->prepare('SELECT id FROM stores WHERE user_id=:id LIMIT 1');$stmt->execute(['id'=>$user['id']]);$store=$stmt->fetch();
$stmt=$pdo->prepare('DELETE FROM store_listings WHERE id=:id AND store_id=:store');
$stmt->execute(['id'=>(int)($_POST['id']??0),'store'=>$store['id']]);
flash($stmt->rowCount()?'Anúncio excluído.':'Anúncio não encontrado.',$stmt->rowCount()?'success':'warning');
header('Location: catalogo.php');exit;
