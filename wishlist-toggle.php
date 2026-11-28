<?php
require_once __DIR__ . '/app/config/database.php';
require_once __DIR__ . '/app/helpers/auth.php';
require_role('consumer');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Método não permitido.'); }
verify_csrf();
$user=current_user(); $recordId=(int)($_POST['record_id']??0);
$check=$pdo->prepare('SELECT id FROM records WHERE id=:id'); $check->execute(['id'=>$recordId]);
if(!$recordId || !$check->fetchColumn()){ http_response_code(404); exit('Disco não encontrado.'); }
$exists=$pdo->prepare('SELECT id FROM wishlist_items WHERE user_id=:u AND record_id=:r');
$exists->execute(['u'=>$user['id'],'r'=>$recordId]);
if($exists->fetchColumn()) { $del=$pdo->prepare('DELETE FROM wishlist_items WHERE user_id=:u AND record_id=:r'); $del->execute(['u'=>$user['id'],'r'=>$recordId]); }
else { $ins=$pdo->prepare('INSERT IGNORE INTO wishlist_items (user_id,record_id) VALUES (:u,:r)'); $ins->execute(['u'=>$user['id'],'r'=>$recordId]); }
$return=$_POST['return']??'wishlist.php';
if(!is_string($return) || !str_starts_with($return,'/') && !preg_match('/^[a-zA-Z0-9_\-]+\.php/', $return)) $return='wishlist.php';
if(str_starts_with($return,'//') || str_contains($return,"\r") || str_contains($return,"\n")) $return='wishlist.php';
header('Location: '.$return); exit;
