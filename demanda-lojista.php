<?php
require_once __DIR__ . '/app/config/database.php';
require_once __DIR__ . '/app/helpers/auth.php';
require_once __DIR__ . '/app/helpers/layout.php';
require_role('store'); $user=current_user();
$s=$pdo->prepare('SELECT id,name FROM stores WHERE user_id=:id LIMIT 1'); $s->execute(['id'=>$user['id']]); $store=$s->fetch();
if(!$store) exit('Perfil de loja não encontrado.');
$stmt=$pdo->prepare("SELECT r.id,r.artist,r.title,r.release_year,r.genre,r.cover_url,COUNT(DISTINCT wi.user_id) AS interested
FROM wishlist_items wi
JOIN users u ON u.id=wi.user_id AND u.role='consumer'
JOIN records r ON r.id=wi.record_id
GROUP BY r.id,r.artist,r.title,r.release_year,r.genre,r.cover_url
ORDER BY interested DESC,r.artist ASC");
$stmt->execute(); $items=$stmt->fetchAll();
page_start('Demanda dos consumidores');
?>
<div class="mb-4"><p class="muted small text-uppercase fw-bold mb-1">Inteligência de demanda</p><h1 class="section-title">O que os consumidores procuram</h1><p class="muted">Veja quais discos estão sendo salvos nas wishlists do DOCK. A contagem é geral da plataforma.</p></div>
<div class="panel p-3 p-lg-4"><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Disco</th><th>Gênero</th><th>Interessados</th></tr></thead><tbody><?php foreach($items as $item): ?><tr><td><strong><?=e($item['artist'])?></strong><div><?=e($item['title'])?> <small class="muted"><?=e((string)$item['release_year'])?></small></div></td><td><?=e($item['genre']??'—')?></td><td><span class="badge badge-status"><?=(int)$item['interested']?></span></td></tr><?php endforeach; ?><?php if(!$items): ?><tr><td colspan="3" class="muted text-center py-4">Ainda não há discos nas wishlists.</td></tr><?php endif; ?></tbody></table></div></div><div class="mt-3"><a href="painel-lojista.php">← Voltar ao painel</a></div>
<?php page_end(); ?>
