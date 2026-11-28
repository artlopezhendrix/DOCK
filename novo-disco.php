<?php
require_once __DIR__ . '/app/config/database.php';
require_once __DIR__ . '/app/helpers/auth.php';
require_once __DIR__ . '/app/helpers/layout.php';
require_role('store');
$user=current_user();
$stmt=$pdo->prepare('SELECT id FROM stores WHERE user_id=:id LIMIT 1'); $stmt->execute(['id'=>$user['id']]); $store=$stmt->fetch();
if(!$store) exit('Perfil de loja não encontrado.');
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf();
    $artist=trim($_POST['artist']??''); $title=trim($_POST['title']??'');
    $label=trim($_POST['label']??''); $year=trim($_POST['release_year']??'');
    $genre=trim($_POST['genre']??''); $cover=trim($_POST['cover_url']??'');
    if ($cover !== '' && (!filter_var($cover, FILTER_VALIDATE_URL) || !in_array(strtolower((string)parse_url($cover, PHP_URL_SCHEME)), ['http','https'], true))) { $cover = ''; $error = 'Informe uma URL de imagem válida iniciada por http:// ou https://.'; }
    $edition=trim($_POST['edition']??''); $media=$_POST['media_condition']??'VG+';
    $sleeve=$_POST['sleeve_condition']??'VG+'; $price=str_replace(',','.',trim($_POST['price']??''));
    $description=trim($_POST['description']??'');
    $conditions=['M','NM','VG+','VG','G','P'];
    if($error !== '') { /* mantém o erro de validação da capa */ } elseif($artist===''||$title===''||!is_numeric($price)||(float)$price<0||!in_array($media,$conditions,true)||!in_array($sleeve,$conditions,true)){ 
        $error='Preencha artista, álbum, preço e condições corretamente.';
    } else {
        try {
            $pdo->beginTransaction();
            $yearValue=($year!=='' && ctype_digit($year))?(int)$year:null;
            // Reutiliza o mesmo registro de álbum quando artista, título e ano coincidem.
            $find=$pdo->prepare('SELECT id FROM records WHERE artist=:artist AND title=:title AND release_year <=> :year LIMIT 1');
            $find->execute(['artist'=>$artist,'title'=>$title,'year'=>$yearValue]);
            $recordId=$find->fetchColumn();
            if(!$recordId){
                $insert=$pdo->prepare('INSERT INTO records (artist,title,label,release_year,genre,cover_url) VALUES (:artist,:title,:label,:year,:genre,:cover)');
                $insert->execute(['artist'=>$artist,'title'=>$title,'label'=>$label?:null,'year'=>$yearValue,'genre'=>$genre?:null,'cover'=>$cover?:null]);
                $recordId=(int)$pdo->lastInsertId();
            } else {
                // Se o álbum já existia sem capa, atualiza a URL informada agora.
                $update=$pdo->prepare("UPDATE records SET cover_url=CASE WHEN :cover_new IS NOT NULL AND :cover_check <> '' THEN :cover_value ELSE cover_url END, label=CASE WHEN (label IS NULL OR label='') AND :label_new IS NOT NULL THEN :label_value ELSE label END, genre=CASE WHEN (genre IS NULL OR genre='') AND :genre_new IS NOT NULL THEN :genre_value ELSE genre END WHERE id=:id");
                $update->execute(['cover_new'=>$cover?:null,'cover_check'=>$cover?:null,'cover_value'=>$cover?:null,'label_new'=>$label?:null,'label_value'=>$label?:null,'genre_new'=>$genre?:null,'genre_value'=>$genre?:null,'id'=>$recordId]);
            }
            $insert=$pdo->prepare("INSERT INTO store_listings (store_id,record_id,edition,media_condition,sleeve_condition,price,description,status) VALUES (:store,:record,:edition,:media,:sleeve,:price,:description,'available')");
            $insert->execute(['store'=>$store['id'],'record'=>$recordId,'edition'=>$edition?:null,'media'=>$media,'sleeve'=>$sleeve,'price'=>$price,'description'=>$description?:null]);
            $pdo->commit();
            flash('Disco adicionado ao catálogo.');
            header('Location: catalogo.php'); exit;
        } catch(Throwable $e) {
            if($pdo->inTransaction()) $pdo->rollBack();
            $error='Não foi possível cadastrar o disco. Confira os dados e tente novamente.';
        }
    }
}
page_start('Adicionar disco');
?>
<div class="row justify-content-center"><div class="col-lg-8"><div class="panel p-4 p-lg-5">
<h1 class="section-title">Adicionar disco</h1><p class="muted mb-4">Publique no DOCK apenas os discos que deseja destacar no catálogo da sua loja.</p>
<?php if($error): ?><div class="alert alert-danger"><?=e($error)?></div><?php endif; ?>
<form method="post"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>">
<h5 class="fw-bold mb-3">Informações do álbum</h5>
<div class="row"><div class="col-md-6 mb-3"><label class="form-label">Artista *</label><input class="form-control" name="artist" required value="<?=e($_POST['artist']??'')?>"></div><div class="col-md-6 mb-3"><label class="form-label">Álbum *</label><input class="form-control" name="title" required value="<?=e($_POST['title']??'')?>"></div></div>
<div class="row"><div class="col-md-4 mb-3"><label class="form-label">Ano</label><input class="form-control" type="number" min="1900" max="2100" name="release_year" value="<?=e($_POST['release_year']??'')?>"></div><div class="col-md-4 mb-3"><label class="form-label">Gravadora</label><input class="form-control" name="label" value="<?=e($_POST['label']??'')?>"></div><div class="col-md-4 mb-3"><label class="form-label">Gênero</label><input class="form-control" name="genre" value="<?=e($_POST['genre']??'')?>"></div></div>
<div class="mb-4"><label class="form-label">URL da imagem da capa</label><input id="coverUrl" class="form-control" type="url" name="cover_url" placeholder="https://..." value="<?=e($_POST['cover_url']??'')?>"><div class="form-text text-secondary">Use o endereço direto da imagem (JPG, PNG ou WEBP), não o link da página do álbum.</div><div class="mt-3 d-flex align-items-center gap-3"><img id="coverPreview" src="<?=e($_POST['cover_url']??'')?>" alt="Prévia da capa" style="width:110px;height:110px;object-fit:cover;border-radius:10px;background:#29252b;<?=empty($_POST['cover_url'])?'display:none;':''?>"><span id="coverPreviewStatus" class="small text-secondary">Pré-visualização da capa</span></div></div>
<hr style="border-color:#ffffff20"><h5 class="fw-bold mb-3">Informações do exemplar na sua loja</h5>
<div class="mb-3"><label class="form-label">Edição / prensagem</label><input class="form-control" name="edition" placeholder="Ex.: edição nacional, 1ª prensagem..." value="<?=e($_POST['edition']??'')?>"></div>
<div class="row"><div class="col-md-6 mb-3"><label class="form-label">Condição do disco</label><select class="form-select" name="media_condition"><?php foreach(['M','NM','VG+','VG','G','P'] as $c): ?><option <?=($_POST['media_condition']??'VG+')===$c?'selected':''?>><?=e($c)?></option><?php endforeach; ?></select></div><div class="col-md-6 mb-3"><label class="form-label">Condição da capa</label><select class="form-select" name="sleeve_condition"><?php foreach(['M','NM','VG+','VG','G','P'] as $c): ?><option <?=($_POST['sleeve_condition']??'VG+')===$c?'selected':''?>><?=e($c)?></option><?php endforeach; ?></select></div></div>
<div class="mb-3"><label class="form-label">Preço (R$) *</label><input class="form-control" name="price" inputmode="decimal" placeholder="Ex.: 89,90" required value="<?=e($_POST['price']??'')?>"></div>
<div class="mb-4"><label class="form-label">Descrição do exemplar</label><textarea class="form-control" rows="3" name="description"><?=e($_POST['description']??'')?></textarea></div>
<button class="btn btn-wine btn-lg">Publicar disco</button> <a class="btn btn-outline-light" href="catalogo.php">Cancelar</a>
</form></div></div></div>
<script>
const coverInput=document.getElementById('coverUrl');
const coverPreview=document.getElementById('coverPreview');
const coverStatus=document.getElementById('coverPreviewStatus');
function previewCover(){const url=coverInput.value.trim();if(!url){coverPreview.style.display='none';coverStatus.textContent='Pré-visualização da capa';return;}coverPreview.style.display='block';coverPreview.src=url;coverStatus.textContent='Carregando imagem...';}
coverInput.addEventListener('input',previewCover);
coverPreview.addEventListener('load',()=>coverStatus.textContent='Capa carregada.');
coverPreview.addEventListener('error',()=>{coverPreview.style.display='none';coverStatus.textContent='Não foi possível carregar esta imagem. Verifique se o link é direto e público.';});
if(coverInput.value.trim()) previewCover();
</script>
<?php page_end(); ?>
