<?php
require_once __DIR__ . '/app/config/database.php';
require_once __DIR__ . '/app/helpers/auth.php';
require_once __DIR__ . '/app/helpers/layout.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM stores WHERE id = :id');
$stmt->execute(['id' => $id]);
$store = $stmt->fetch();

if (!$store) {
    http_response_code(404);
    exit('Loja não encontrada.');
}

$stmt = $pdo->prepare("SELECT sl.*, r.artist, r.title, r.release_year, r.genre, r.cover_url
    FROM store_listings sl
    JOIN records r ON r.id = sl.record_id
    WHERE sl.store_id = :id AND sl.status = 'available'
    ORDER BY sl.created_at DESC");
$stmt->execute(['id' => $id]);
$listings = $stmt->fetchAll();
$user = current_user();
$whatsapp = preg_replace('/\D+/', '', (string)($store['phone'] ?? ''));
$whatsapp = $whatsapp !== '' && !str_starts_with($whatsapp, '55') ? '55' . $whatsapp : $whatsapp;

page_start($store['name']);
?>
<style>
.store-profile { background:linear-gradient(145deg,#21191e,#17171d); border:1px solid #ffffff14; border-radius:20px; padding:clamp(1.25rem,3vw,2rem); }
.store-profile-label { color:#e68b9a; font-size:.7rem; font-weight:800; letter-spacing:.17em; text-transform:uppercase; }
.store-record-card { height:100%; overflow:hidden; background:linear-gradient(145deg,#202027,#17171c); border:1px solid #ffffff13; border-radius:16px; transition:transform .2s,border-color .2s; }
.store-record-card:hover { transform:translateY(-4px); border-color:#c43b5480; }
.store-record-cover { width:100%; aspect-ratio:1/1; position:relative; overflow:hidden; background:radial-gradient(circle at 30% 25%,#4a303b,#211c25 58%,#111116); display:grid; place-items:center; }
.store-record-cover img { position:absolute; inset:0; width:100%; height:100%; object-fit:cover; display:block; }
.store-record-placeholder { width:100%; height:100%; display:flex; flex-direction:column; justify-content:center; align-items:center; padding:1.25rem; text-align:center; color:#eee; background:radial-gradient(circle at 30% 25%,#633747,#2a202a 58%,#111116); }
.store-record-placeholder::before { content:""; width:42%; aspect-ratio:1; border:1px solid #ffffff35; border-radius:50%; box-shadow:0 0 0 10px #ffffff08,0 0 0 22px #ffffff06; position:absolute; }
.store-record-placeholder strong,.store-record-placeholder small { position:relative; z-index:1; text-shadow:0 2px 10px #000; }
.store-record-placeholder strong { font-size:clamp(.8rem,1.5vw,1rem); font-weight:800; text-transform:uppercase; }
.store-record-placeholder small { font-size:.65rem; color:#d0c4c9; margin-bottom:.45rem; }
.store-record-info { padding:1rem; }
.store-record-artist { color:#aaa5ad; font-size:.72rem; font-weight:700; text-transform:uppercase; letter-spacing:.04em; }
.store-record-title { color:#fff; font-weight:800; font-size:.98rem; line-height:1.35; margin:.25rem 0 .45rem; overflow-wrap:anywhere; }
.store-record-meta { color:#a8a5ad; font-size:.72rem; }
.store-record-bottom { display:flex; justify-content:space-between; align-items:center; gap:.5rem; margin-top:.9rem; padding-top:.75rem; border-top:1px solid #ffffff14; }
.store-record-price { color:#fff; font-weight:800; white-space:nowrap; }
.store-record-condition { color:#aaa5ad; font-size:.72rem; }
</style>

<section class="store-profile mb-4">
    <div class="store-profile-label mb-2">Loja independente</div>
    <h1 class="section-title mb-2"><?= e($store['name']) ?></h1>
    <p class="muted mb-3"><?= e(trim(($store['city'] ?? '') . ' / ' . ($store['state'] ?? ''), ' /')) ?></p>
    <?php if (!empty($store['description'])): ?>
        <p class="mb-3"><?= nl2br(e($store['description'])) ?></p>
    <?php endif; ?>
    <?php if (!empty($store['specialties'])): ?>
        <p class="mb-2"><strong>Especialidades:</strong> <?= e($store['specialties']) ?></p>
    <?php endif; ?>
    <div class="d-flex flex-wrap gap-3 muted small align-items-center">
        <?php if (!empty($store['phone'])): ?><span><strong>Contato:</strong> <?= e($store['phone']) ?></span><?php endif; ?>
        <?php if (!empty($store['instagram'])): ?><span><strong>Instagram:</strong> <?= e($store['instagram']) ?></span><?php endif; ?>
        <?php if ($whatsapp !== ''): ?><a class="btn btn-sm btn-outline-light rounded-pill" target="_blank" rel="noopener" href="https://wa.me/<?= e($whatsapp) ?>">Conversar no WhatsApp</a><?php endif; ?>
    </div>
</section>

<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
    <div>
        <div class="store-profile-label">Garimpo da loja</div>
        <h2 class="section-title mb-0">Discos disponíveis</h2>
    </div>
    <span class="muted small"><?= count($listings) ?> <?= count($listings) === 1 ? 'disco anunciado' : 'discos anunciados' ?></span>
</div>

<?php if (!$listings): ?>
    <div class="panel p-4 muted">Esta loja ainda não publicou discos no catálogo.</div>
<?php else: ?>
    <div class="row g-3 g-lg-4">
        <?php foreach ($listings as $item): ?>
            <div class="col-12 col-sm-6 col-lg-4">
                <article class="store-record-card">
                    <div class="store-record-cover">
                        <?php if (!empty($item['cover_url'])): ?>
                            <img src="<?= e($item['cover_url']) ?>" alt="Capa de <?= e($item['title']) ?>" loading="lazy" referrerpolicy="no-referrer" onerror="this.remove();this.nextElementSibling.hidden=false;">
                        <?php endif; ?>
                        <div class="store-record-placeholder" <?= !empty($item['cover_url']) ? 'hidden' : '' ?>>
                            <small><?= e($item['artist']) ?></small>
                            <strong><?= e($item['title']) ?></strong>
                        </div>
                    </div>
                    <div class="store-record-info">
                        <div class="store-record-artist"><?= e($item['artist']) ?></div>
                        <h3 class="store-record-title"><?= e($item['title']) ?></h3>
                        <div class="store-record-meta">
                            <?php if (!empty($item['release_year'])): ?><?= e((string)$item['release_year']) ?><?php endif; ?>
                            <?php if (!empty($item['genre'])): ?><?= !empty($item['release_year']) ? ' · ' : '' ?><?= e($item['genre']) ?><?php endif; ?>
                        </div>
                        <div class="store-record-bottom">
                            <span class="store-record-condition">Mídia: <?= e($item['media_condition'] ?? '—') ?></span>
                            <span class="store-record-price">R$ <?= number_format((float)$item['price'], 2, ',', '.') ?></span>
                        </div>
                        <?php if ($user && ($user['role'] ?? '') === 'consumer'): ?>
                            <a class="btn btn-sm btn-wine rounded-pill w-100 mt-3" href="solicitar-reserva.php?id=<?= (int)$item['id'] ?>">Solicitar reserva</a>
                        <?php endif; ?>
                    </div>
                </article>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php page_end(); ?>
