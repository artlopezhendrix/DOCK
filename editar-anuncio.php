<?php
require_once __DIR__ . '/app/config/database.php';
require_once __DIR__ . '/app/helpers/auth.php';
require_once __DIR__ . '/app/helpers/layout.php';
require_role('store');
$user=current_user();
$stmt=$pdo->prepare('SELECT id FROM stores WHERE user_id=:id LIMIT 1'); $stmt->execute(['id'=>$user['id']]); $store=$stmt->fetch();
$id=(int)($_GET['id']??0);
$stmt=$pdo->prepare('SELECT sl.*,r.artist,r.title,r.label,r.release_year,r.genre,r.cover_url FROM store_listings sl JOIN records r ON r.id=sl.record_id WHERE sl.id=:id AND sl.store_id=:store');
$stmt->execute(['id'=>$id,'store'=>$store['id']]); $item=$stmt->fetch();
if(!$item){http_response_code(404);exit('Anúncio não encontrado.');}
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 $price=str_replace(',','.',trim($_POST['price']??'')); $status=$_POST['status']??'available';
 $allowed=['available','reserved','sold','hidden'];
 if(!is_numeric($price)||(float)$price<0||!in_array($status,$allowed,true)) $error='Confira preço e status.';
 else {
  $stmt=$pdo->prepare('UPDATE store_listings SET edition=:edition,media_condition=:media,sleeve_condition=:sleeve,price=:price,description=:description,status=:status WHERE id=:id AND store_id=:store');
  $cover=trim($_POST['cover_url']??'');
  if($cover!=='' && (!filter_var($cover,FILTER_VALIDATE_URL) || !in_array(strtolower((string)parse_url($cover,PHP_URL_SCHEME)),['http','https'],true))) $error='Informe uma URL de capa válida (http ou https).';
  if(!$error){
  $stmt->execute(['edition'=>trim($_POST['edition']??'')?:null,'media'=>$_POST['media_condition'],'sleeve'=>$_POST['sleeve_condition'],'price'=>$price,'description'=>trim($_POST['description']??'')?:null,'status'=>$status,'id'=>$id,'store'=>$store['id']]);
  $up=$pdo->prepare("UPDATE records SET cover_url=CASE WHEN :cover_new IS NOT NULL AND :cover_check<>'' THEN :cover_value ELSE cover_url END WHERE id=:record");
  $up->execute(['cover_new'=>$cover?:null,'cover_check'=>$cover?:null,'cover_value'=>$cover?:null,'record'=>$item['record_id']]);
    flash('Anúncio atualizado.'); header('Location: catalogo.php'); exit;
  }
 }
 $item=array_merge($item,$_POST);
}
page_start('Editar anúncio');
?>
<div class="row justify-content-center"><div class="col-lg-7"><div class="panel p-4 p-lg-5">
<h1 class="section-title">Editar anúncio</h1><p class="muted"><?=e($item['artist'])?> — <?=e($item['title'])?></p>
<?php if($error): ?><div class="alert alert-danger"><?=e($error)?></div><?php endif; ?>
<form method="post"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>">
<div class="mb-3"><label class="form-label">URL da imagem da capa</label><input class="form-control" type="url" name="cover_url" value="<?=e($item['cover_url']??'')?>" placeholder="https://..."><div class="form-text text-secondary">Informe o link direto e público da imagem.</div></div>
<div class="mb-3"><label class="form-label">Edição / prensagem</label><input class="form-control" name="edition" value="<?=e($item['edition'])?>"></div>
<div class="row"><div class="col-md-6 mb-3"><label class="form-label">Condição do disco</label><select class="form-select" name="media_condition"><?php foreach(['M','NM','VG+','VG','G','P'] as $c): ?><option <?=($item['media_condition']??'')===$c?'selected':''?>><?=e($c)?></option><?php endforeach;?></select></div><div class="col-md-6 mb-3"><label class="form-label">Condição da capa</label><select class="form-select" name="sleeve_condition"><?php foreach(['M','NM','VG+','VG','G','P'] as $c): ?><option <?=($item['sleeve_condition']??'')===$c?'selected':''?>><?=e($c)?></option><?php endforeach;?></select></div></div>
<div class="mb-3"><label class="form-label">Preço (R$)</label><input class="form-control" name="price" required value="<?=e((string)$item['price'])?>"></div>
<div class="mb-3"><label class="form-label">Status</label><select class="form-select" name="status"><?php foreach(['available'=>'Disponível','reserved'=>'Reservado','sold'=>'Vendido','hidden'=>'Oculto'] as $k=>$v): ?><option value="<?=e($k)?>" <?=($item['status']??'')===$k?'selected':''?>><?=e($v)?></option><?php endforeach;?></select></div>
<div class="mb-4"><label class="form-label">Descrição</label><textarea class="form-control" name="description" rows="4"><?=e($item['description'])?></textarea></div>
<button class="btn btn-wine">Salvar alterações</button> <a class="btn btn-outline-light" href="catalogo.php">Cancelar</a>
</form></div></div></div>
<?php page_end(); ?>
