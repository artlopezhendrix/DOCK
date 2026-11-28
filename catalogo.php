<?php
require_once __DIR__ . '/app/config/database.php';
require_once __DIR__ . '/app/helpers/auth.php';
require_once __DIR__ . '/app/helpers/layout.php';
require_role('store');
$user=current_user();
$stmt=$pdo->prepare('SELECT id,name FROM stores WHERE user_id=:id LIMIT 1');
$stmt->execute(['id'=>$user['id']]); $store=$stmt->fetch();
if(!$store) exit('Perfil de loja não encontrado.');
$stmt=$pdo->prepare("SELECT sl.*,r.artist,r.title,r.release_year,r.genre,r.cover_url FROM store_listings sl JOIN records r ON r.id=sl.record_id WHERE sl.store_id=:id ORDER BY sl.created_at DESC");
$stmt->execute(['id'=>$store['id']]); $listings=$stmt->fetchAll();
page_start('Meu catálogo');
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
<div><p class="muted text-uppercase small fw-bold mb-1">Gestão da loja</p><h1 class="section-title mb-1">Meu catálogo</h1><p class="muted mb-0"><?=e($store['name'])?> · <?=count($listings)?> anúncio(s)</p></div>
<a class="btn btn-wine" href="novo-disco.php">+ Adicionar disco</a>
</div>
<div class="panel p-3 p-lg-4">
<?php if(!$listings): ?><div class="text-center py-5"><h3>Nenhum disco cadastrado ainda.</h3><p class="muted">Comece adicionando os primeiros discos selecionados da sua loja.</p><a class="btn btn-wine" href="novo-disco.php">Cadastrar primeiro disco</a></div>
<?php else: ?>
<div class="table-responsive"><table class="table align-middle"><thead><tr><th>Disco</th><th>Condição</th><th>Preço</th><th>Status</th><th class="text-end">Ações</th></tr></thead><tbody>
<?php foreach($listings as $item): ?><tr>
<td><div class="d-flex align-items-center gap-3"><?php if(!empty($item['cover_url'])): ?><img class="cover" src="<?=e($item['cover_url'])?>" alt="Capa de <?=e($item['title'])?>" referrerpolicy="no-referrer" onerror="this.outerHTML='<div class=\\"cover d-flex align-items-center justify-content-center small muted\\">DOCK</div>'"><?php else: ?><div class="cover d-flex align-items-center justify-content-center small muted">DOCK</div><?php endif; ?><div><strong><?=e($item['artist'])?></strong><div><?=e($item['title'])?></div><small class="muted"><?=e((string)$item['release_year'])?></small></div></div></td>
<td><?=e($item['media_condition']??'—')?></td><td>R$ <?=number_format((float)$item['price'],2,',','.')?></td><td><span class="badge badge-status"><?=e($item['status'])?></span></td>
<td class="text-end"><a class="btn btn-sm btn-outline-light" href="editar-anuncio.php?id=<?=(int)$item['id']?>">Editar</a>
<form class="d-inline" method="post" action="excluir-anuncio.php" onsubmit="return confirm('Excluir este anúncio?')"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="id" value="<?=(int)$item['id']?>"><button class="btn btn-sm btn-outline-danger">Excluir</button></form></td>
</tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?>
</div>
<div class="mt-3"><a href="painel-lojista.php">← Voltar ao painel</a></div>
<?php page_end(); ?>
