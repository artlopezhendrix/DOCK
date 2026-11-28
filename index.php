<?php
require_once __DIR__ . '/app/config/database.php';
require_once __DIR__ . '/app/helpers/auth.php';
$user = current_user();
$term = trim($_GET['q'] ?? '');
$genresStmt = $pdo->query("SELECT DISTINCT genre FROM records r JOIN store_listings sl ON sl.record_id=r.id WHERE sl.status='available' AND genre IS NOT NULL AND TRIM(genre)<>'' ORDER BY genre");
$availableGenres = $genresStmt->fetchAll(PDO::FETCH_COLUMN);
$storesFilterStmt = $pdo->query("SELECT DISTINCT s.id, s.name FROM stores s JOIN store_listings sl ON sl.store_id=s.id WHERE sl.status='available' ORDER BY s.name");
$filterStores = $storesFilterStmt->fetchAll();
$wishlistIds = [];
if ($user && ($user['role'] ?? '') === 'consumer') { $w=$pdo->prepare('SELECT record_id FROM wishlist_items WHERE user_id=:uid'); $w->execute(['uid'=>$user['id']]); $wishlistIds=array_map('intval',$w->fetchAll(PDO::FETCH_COLUMN)); }
$sql = "SELECT sl.id AS listing_id, sl.price, sl.media_condition, sl.sleeve_condition, sl.edition,
               r.artist, r.title, r.release_year, r.genre, r.cover_url,
               s.id AS store_id, sl.record_id, s.name AS store_name, s.city, s.state
        FROM store_listings sl
        JOIN records r ON r.id = sl.record_id
        JOIN stores s ON s.id = sl.store_id
        WHERE sl.status = 'available'";
$params = [];
if ($term !== '') {
    $sql .= " AND (r.artist LIKE :q OR r.title LIKE :q OR r.genre LIKE :q OR s.name LIKE :q)";
    $params['q'] = '%' . $term . '%';
}
$sql .= " ORDER BY sl.created_at DESC LIMIT 60";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$listings = $stmt->fetchAll();
$storesStmt = $pdo->query("SELECT s.id, s.name, s.description, s.specialties, s.city, s.state, s.latitude, s.longitude,
                                  COUNT(sl.id) AS available_count
                           FROM stores s
                           LEFT JOIN store_listings sl ON sl.store_id=s.id AND sl.status='available'
                           GROUP BY s.id
                           ORDER BY s.created_at DESC LIMIT 12");
$stores = $storesStmt->fetchAll();
$mapStoresStmt = $pdo->query("SELECT id, name, city, state, latitude, longitude FROM stores WHERE latitude IS NOT NULL AND longitude IS NOT NULL ORDER BY name");
$mapStores = $mapStoresStmt->fetchAll();
function dock_h($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="pt-BR" data-bs-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="DOCK — descubra discos, lojas independentes e novos caminhos para o seu garimpo musical.">
  <title>DOCK — O garimpo digital de discos independentes</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  <style>
    :root {
      --dock-red: #e63946;
      --dock-red-dark: #4a0000;
      --dock-bg: #0d0d0f;
      --dock-panel: #151518;
      --dock-muted: #a7a7ad;
      --dock-line: rgba(255,255,255,.09);
    }
    * { font-family: "Montserrat", sans-serif; }
    html { scroll-behavior: smooth; }
    body {
      color: #f7f7f8;
      background:
        radial-gradient(ellipse at 88% 0%, rgba(74,0,0,.48), transparent 35rem),
        radial-gradient(ellipse at 0% 38%, rgba(65,0,10,.18), transparent 35rem),
        var(--dock-bg);
      min-height: 100vh;
    }
    a { text-decoration: none; }
    .navbar {
      background: rgba(10,10,12,.78);
      backdrop-filter: blur(16px);
      border-bottom: 1px solid var(--dock-line);
    }
    .navbar-brand { font-size: 1.75rem; font-weight: 900; letter-spacing: .24em; }
    .brand-dot { color: var(--dock-red); }
    .nav-link { color: #ddd !important; font-size: .78rem; font-weight: 700; letter-spacing: .09em; }
    .nav-link:hover { color: var(--dock-red) !important; }
    .btn-dock {
      display: inline-flex; align-items: center; justify-content: center; gap: .55rem;
      border: 1px solid var(--dock-red); background: var(--dock-red); color: white;
      border-radius: 999px; padding: .85rem 1.35rem; font-weight: 800; font-size: .78rem;
      letter-spacing: .07em; transition: .25s ease;
    }
    .btn-dock:hover { background: #bd2633; border-color: #bd2633; color: white; transform: translateY(-2px); }
    .btn-dock-outline {
      background: transparent; border: 1px solid rgba(255,255,255,.35); color: white;
    }
    .btn-dock-outline:hover { background: white; color: #111; border-color: white; }
    .eyebrow { color: #ff6570; font-size: .72rem; font-weight: 800; letter-spacing: .2em; text-transform: uppercase; }
    .hero { min-height: 650px; display: flex; align-items: center; padding: 7rem 0 5rem; overflow: hidden; }
    .hero h1 { font-size: clamp(2.8rem, 6vw, 5.65rem); line-height: .99; font-weight: 900; letter-spacing: -.065em; max-width: 760px; }
    .hero h1 span { color: var(--dock-red); }
    .hero-copy { color: #c1c1c7; max-width: 550px; line-height: 1.8; }
    .hero-note { color: #85858d; font-size: .72rem; letter-spacing: .04em; }
    .hero-art { min-height: 430px; display: grid; place-items: center; position: relative; }
    .vinyl {
      width: min(390px, 78vw); aspect-ratio: 1; border-radius: 50%; position: relative;
      background: repeating-radial-gradient(circle, #19191b 0 2px, #09090a 3px 6px, #202023 7px 8px);
      box-shadow: 0 35px 90px rgba(0,0,0,.75), 0 0 75px rgba(230,57,70,.12);
      animation: spin 24s linear infinite;
    }
    .vinyl::before {
      content: ""; position: absolute; inset: 0; border-radius: 50%;
      background: conic-gradient(from 20deg, transparent 0 15%, rgba(255,255,255,.13) 18%, transparent 24% 55%, rgba(255,255,255,.08) 61%, transparent 67%);
    }
    .vinyl-label {
      position: absolute; width: 34%; aspect-ratio: 1; border-radius: 50%; top: 33%; left: 33%;
      display: grid; place-items: center; text-align: center;
      background: radial-gradient(circle at 35% 30%, #8d1823, #390008 75%);
      border: 2px dashed rgba(255,255,255,.24); box-shadow: 0 0 30px #000;
      font-weight: 900; letter-spacing: .18em; font-size: .68rem;
    }
    .vinyl-label::after { content: ""; width: 11px; height: 11px; border-radius: 50%; background: #080808; position: absolute; }
    .orbit-tag {
      position: absolute; padding: .75rem 1rem; border: 1px solid var(--dock-line);
      border-radius: 12px; background: rgba(20,20,23,.88); backdrop-filter: blur(12px);
      color: #e6e6e8; font-size: .72rem; font-weight: 700; box-shadow: 0 12px 35px #0008;
    }
    .orbit-tag i { color: var(--dock-red); margin-right: .4rem; }
    .tag-one { top: 12%; left: -2%; } .tag-two { bottom: 13%; right: -2%; }
    @keyframes spin { to { transform: rotate(360deg); } }
    .trust-strip { border-top: 1px solid var(--dock-line); border-bottom: 1px solid var(--dock-line); background: rgba(255,255,255,.018); }
    .trust-item { color: #b9b9bf; font-size: .76rem; font-weight: 700; letter-spacing: .04em; }
    .trust-item i { color: var(--dock-red); margin-right: .5rem; }
    section { scroll-margin-top: 90px; }
    .section-pad { padding: 6rem 0; }
    .section-title { font-size: clamp(2rem, 4vw, 3.3rem); font-weight: 900; letter-spacing: -.05em; }
    .section-subtitle { color: var(--dock-muted); line-height: 1.8; max-width: 650px; }
    .search-panel {
      background: rgba(22,22,25,.9); border: 1px solid var(--dock-line); border-radius: 18px;
      padding: 1rem; box-shadow: 0 18px 50px #0004;
    }
    .search-control {
      width: 100%; background: #0d0d0f; border: 1px solid var(--dock-line); color: white;
      border-radius: 10px; padding: .95rem 1rem; outline: none;
    }
    .search-control:focus { border-color: var(--dock-red); box-shadow: 0 0 0 3px #e6394622; }
    .filter-chip {
      border: 1px solid var(--dock-line); color: #c5c5ca; background: transparent; border-radius: 999px;
      padding: .55rem .95rem; font-size: .72rem; font-weight: 700; transition: .2s;
    }
    .filter-chip:hover, .filter-chip.active { color: white; border-color: var(--dock-red); background: #e639461c; }
    .record-card, .store-card, .feature-card {
      background: linear-gradient(145deg, rgba(27,27,31,.96), rgba(16,16,18,.96));
      border: 1px solid var(--dock-line); border-radius: 17px; overflow: hidden; height: 100%;
      transition: transform .25s, border-color .25s, box-shadow .25s;
    }
    .record-card:hover, .store-card:hover, .feature-card:hover {
      transform: translateY(-6px); border-color: #e6394677; box-shadow: 0 18px 45px #0006;
    }
    .cover {
      aspect-ratio: 1 / 1; display: grid; place-items: center; position: relative; overflow: hidden;
      background: #25252a; isolation: isolate;
    }
    .cover::before, .cover::after { content: ""; position: absolute; border-radius: 50%; z-index: -1; }
    .cover::before { width: 78%; aspect-ratio: 1; border: 1px solid #ffffff35; box-shadow: 0 0 0 13px #00000012, 0 0 0 28px #ffffff0c; }
    .cover::after { width: 17%; aspect-ratio: 1; background: #0c0c0e; border: 5px solid #ffffff24; }
    .cover-art { text-align: center; font-weight: 900; text-transform: uppercase; letter-spacing: .09em; padding: 1rem; text-shadow: 0 2px 12px #0008; position:relative; z-index:1; }
    .cover-photo { position:absolute; inset:0; width:100%; height:100%; object-fit:cover; z-index:0; }
    .cover-art small { display: block; font-size: .55rem; letter-spacing: .25em; margin-bottom: .6rem; }
    .cover-1 { background: radial-gradient(circle at 30% 20%, #d86a3c, #6e1d27 52%, #171014); }
    .cover-2 { background: linear-gradient(135deg, #d4b36b, #6c5a37 50%, #20221b); }
    .cover-3 { background: radial-gradient(circle at 70% 30%, #a5b9aa, #254b46 50%, #101b20); }
    .cover-4 { background: linear-gradient(145deg, #533b79, #1b1730 65%, #09090d); }
    .cover-5 { background: radial-gradient(circle, #e3a7a0, #9e3f50 48%, #2b101b); }
    .cover-6 { background: linear-gradient(135deg, #6c7b8b, #293747 55%, #10141b); }
    .record-info { padding: 1.1rem; }
    .record-artist { color: #a7a7ad; font-size: .7rem; font-weight: 600; }
    .record-title { font-size: 1rem; font-weight: 800; margin: .2rem 0 .65rem; }
    .record-meta { color: #8f8f97; font-size: .68rem; }
    .record-price { font-weight: 900; font-size: 1.05rem; }
    .record-store { color: #b7b7bd; font-size: .7rem; }
    .favorite-btn {
      position: absolute; top: .75rem; right: .75rem; width: 37px; height: 37px; border-radius: 50%;
      border: 1px solid #ffffff35; background: #080808a8; color: white; z-index: 2;
    }
    .favorite-btn.active { color: #ff6874; border-color: #ff6874; }
    .badge-demo { color: #ffb6bc; background: #e639461a; border: 1px solid #e6394640; font-size: .6rem; letter-spacing: .08em; }
    .store-symbol {
      width: 58px; height: 58px; border-radius: 15px; display: grid; place-items: center;
      background: #e639461b; color: #ff6874; font-size: 1.35rem; border: 1px solid #e6394640;
    }
    .store-card { padding: 1.4rem; }
    .store-name { font-size: 1.05rem; font-weight: 800; }
    .store-detail { color: var(--dock-muted); font-size: .76rem; line-height: 1.7; }
    .feature-card { padding: 1.7rem; }
    .feature-icon { color: var(--dock-red); font-size: 1.5rem; margin-bottom: 1.2rem; }
    .feature-card h3 { font-size: 1rem; font-weight: 800; }
    .feature-card p { color: var(--dock-muted); font-size: .82rem; line-height: 1.8; margin: 0; }
    .steps-number {
      display: inline-grid; place-items: center; width: 42px; height: 42px; border-radius: 50%;
      background: #e639461b; color: #ff6974; border: 1px solid #e6394655; font-weight: 900;
    }
    .cta-panel {
      border: 1px solid #e639464d; border-radius: 24px; padding: clamp(2rem, 5vw, 4rem);
      background: radial-gradient(circle at 100% 0%, #5a0b14 0, transparent 42%), #171215;
      box-shadow: 0 25px 70px #0005;
    }
    footer { border-top: 1px solid var(--dock-line); background: #080809; }
    .footer-link { color: #a6a6ad; font-size: .78rem; }
    .footer-link:hover { color: white; }
    .empty-state { color: #aaa; border: 1px dashed var(--dock-line); border-radius: 16px; padding: 2rem; text-align: center; }
    @media (max-width: 991px) {
      .hero { padding-top: 5rem; text-align: center; }
      .hero-copy { margin-inline: auto; }
      .hero-art { min-height: 350px; }
      .tag-one { left: 2%; } .tag-two { right: 2%; }
    }
    @media (max-width: 575px) {
      .hero { min-height: auto; padding: 5rem 0 3rem; }
      .hero-art { min-height: 300px; }
      .vinyl { width: min(280px, 75vw); }
      .orbit-tag { font-size: .62rem; padding: .6rem .7rem; }
      .tag-one { top: 7%; } .tag-two { bottom: 7%; }
      .section-pad { padding: 4.2rem 0; }
    }
    @media (prefers-reduced-motion: reduce) {
      *, *::before, *::after { scroll-behavior: auto !important; animation-duration: .01ms !important; transition-duration: .01ms !important; }
    }
  </style>
</head>
<body>
  <nav class="navbar navbar-expand-lg navbar-dark sticky-top">
    <div class="container py-2">
      <a class="navbar-brand text-white" href="#">DOCK<span class="brand-dot">.</span></a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#dockNav" aria-controls="dockNav" aria-expanded="false" aria-label="Abrir menu">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="dockNav">
        <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-3">
          <li class="nav-item"><a class="nav-link" href="#catalogo">GARIMPAR</a></li>
          <li class="nav-item"><a class="nav-link" href="#lojas">LOJAS</a></li>
          <li class="nav-item"><a class="nav-link" href="#mapa-lojas">MAPA</a></li>
          <li class="nav-item"><a class="nav-link" href="#como-funciona">COMO FUNCIONA</a></li>
          <?php if ($user && ($user['role'] ?? '') === 'consumer'): ?><li class="nav-item"><a class="nav-link" href="wishlist.php">MINHA WISHLIST</a></li><li class="nav-item"><a class="nav-link" href="minhas-reservas.php">MINHAS RESERVAS</a></li><?php endif; ?>
          <?php if ($user): ?>
            <?php if (($user['role'] ?? '') === 'store'): ?>
              <li class="nav-item"><a class="nav-link" href="painel-lojista.php">PAINEL DA LOJA</a></li>
              <li class="nav-item"><a class="nav-link" href="catalogo.php">MEU CATÁLOGO</a></li>
              <li class="nav-item"><a class="nav-link" href="reservas-lojista.php">RESERVAS</a></li>
            <?php endif; ?>
            <li class="nav-item"><span class="nav-link"><?= dock_h($user['name'] ?? 'USUÁRIO') ?></span></li>
            <li class="nav-item"><a class="btn-dock btn-dock-outline py-2 px-4" href="logout.php">SAIR</a></li>
          <?php else: ?>
            <li class="nav-item"><a class="nav-link" href="login.php">ENTRAR</a></li>
            <li class="nav-item ms-lg-2"><a class="btn-dock py-2 px-4" href="cadastro.php">CRIAR CONTA <i class="fa-solid fa-arrow-right"></i></a></li>
          <?php endif; ?>
        </ul>
      </div>
    </div>
  </nav>

  <main>
    <section class="hero">
      <div class="container">
        <div class="row align-items-center gy-5">
          <div class="col-lg-7">
            <div class="eyebrow mb-4">Música boa não tem endereço único</div>
            <h1 class="mb-4">O seu próximo disco está <span>por aí.</span></h1>
            <p class="hero-copy fs-6 mb-4">Explore acervos selecionados de lojas independentes, encontre aquela edição que faltava na coleção e descubra novos lugares para fazer seu próximo garimpo.</p>
            <div class="d-flex flex-wrap gap-3 justify-content-center justify-content-lg-start">
              <a class="btn-dock" href="#catalogo">EXPLORAR DISCOS <i class="fa-solid fa-arrow-right"></i></a>
              <a class="btn-dock btn-dock-outline" href="#lojas">CONHECER LOJAS</a>
            </div>
            <p class="hero-note mt-4 mb-0"><i class="fa-solid fa-record-vinyl me-2"></i>Um catálogo coletivo de lojas independentes. Sem intermediar a compra.</p>
          </div>
          <div class="col-lg-5">
            <div class="hero-art">
              <div class="orbit-tag tag-one"><i class="fa-solid fa-store"></i> Lojas independentes</div>
              <div class="vinyl"><div class="vinyl-label">DOCK<br><small>INDEPENDENT RECORDS</small></div></div>
              <div class="orbit-tag tag-two"><i class="fa-solid fa-magnifying-glass"></i> Seu próximo achado</div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <div class="trust-strip py-4">
      <div class="container">
        <div class="row g-3 text-center">
          <div class="col-6 col-lg-3 trust-item"><i class="fa-solid fa-compass"></i> Descubra novas lojas</div>
          <div class="col-6 col-lg-3 trust-item"><i class="fa-solid fa-record-vinyl"></i> Garimpe entre acervos</div>
          <div class="col-6 col-lg-3 trust-item"><i class="fa-solid fa-heart"></i> Monte sua lista de desejos</div>
          <div class="col-6 col-lg-3 trust-item"><i class="fa-solid fa-handshake"></i> Negocie direto com a loja</div>
        </div>
      </div>
    </div>

    <section id="catalogo" class="section-pad">
      <div class="container">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-3 mb-4">
          <div>
            <div class="eyebrow mb-2">Comece a procurar</div>
            <h2 class="section-title mb-2">Garimpe seu próximo disco.</h2>
            <p class="section-subtitle mb-0">Pesquise por artista, álbum ou loja e encontre anúncios publicados por diferentes vendedores.</p>
          </div>
          <span class="badge rounded-pill badge-demo px-3 py-2 align-self-start align-self-lg-end">CATÁLOGO DAS LOJAS</span>
        </div>

        <div class="search-panel mb-4">
          <div class="row g-3 align-items-center">
            <div class="col-lg-8">
              <div class="position-relative">
                <i class="fa-solid fa-magnifying-glass position-absolute top-50 translate-middle-y ms-3 text-secondary"></i>
                <input id="recordSearch" class="search-control ps-5" type="search" placeholder="Busque por artista, álbum, gênero ou loja..." aria-label="Buscar discos">
              </div>
            </div>
            <div class="col-lg-4">
              <select id="sortRecords" class="search-control" aria-label="Ordenar discos">
                <option value="featured">Ordenação: em destaque</option>
                <option value="price-asc">Menor preço</option>
                <option value="price-desc">Maior preço</option>
                <option value="title">Nome do álbum</option>
              </select>
            </div>
          </div>
          <div class="row g-2 mt-2">
            <div class="col-md-4"><select id="storeFilter" class="search-control"><option value="all">Todas as lojas</option><?php foreach($filterStores as $fs): ?><option value="<?=(int)$fs['id']?>"><?=dock_h($fs['name'])?></option><?php endforeach; ?></select></div>
            <div class="col-6 col-md-2"><input id="minPrice" class="search-control" type="number" min="0" step="0.01" placeholder="Preço mínimo"></div>
            <div class="col-6 col-md-2"><input id="maxPrice" class="search-control" type="number" min="0" step="0.01" placeholder="Preço máximo"></div>
          </div>
          <div class="d-flex flex-wrap gap-2 mt-3" id="genreFilters">
            <button class="filter-chip active" data-genre="all">Todos</button>
            <?php foreach($availableGenres as $genre): $gkey=mb_strtolower(trim($genre),'UTF-8'); $gkey=strtr($gkey,['á'=>'a','à'=>'a','ã'=>'a','â'=>'a','é'=>'e','ê'=>'e','í'=>'i','ó'=>'o','ô'=>'o','õ'=>'o','ú'=>'u','ç'=>'c']); $gkey=preg_replace('/\s+/u','',$gkey); ?>
              <button class="filter-chip" data-genre="<?=dock_h($gkey)?>"><?=dock_h($genre)?></button>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="row g-4" id="recordGrid" aria-live="polite">
          <?php foreach ($listings as $item):
            $searchText = strtolower($item['artist'].' '.$item['title'].' '.$item['store_name'].' '.$item['genre']);
            $genreKey = strtolower((string)$item['genre']);
            $genreKey = str_replace(['á','à','ã','â','é','ê','í','ó','ô','õ','ú','ç',' '], ['a','a','a','a','e','e','i','o','o','o','u','c',''], $genreKey);
            $coverUrl = trim((string)($item['cover_url'] ?? ''));
          ?>
          <div class="col-6 col-lg-4 col-xl-2 record-item"
               data-title="<?=dock_h($searchText)?>" data-genre="<?=dock_h($genreKey)?>" data-price="<?=number_format((float)$item['price'],2,'.','')?>" data-store="<?=(int)$item['store_id']?>">
            <article class="record-card">
              <div class="cover">
                <?php if ($user && ($user['role'] ?? '') === 'consumer'): ?><form method="post" action="wishlist-toggle.php" class="position-absolute top-0 end-0 m-2" style="z-index:3"><input type="hidden" name="csrf_token" value="<?=dock_h(csrf_token())?>"><input type="hidden" name="record_id" value="<?=(int)$item['record_id']?>"><input type="hidden" name="return" value="<?=dock_h($_SERVER['REQUEST_URI'] ?? '/DOCK/index.php')?>"><button class="favorite-btn <?=in_array((int)$item['record_id'],$wishlistIds,true)?'active':''?>" title="Salvar na wishlist"><i class="fa-<?=in_array((int)$item['record_id'],$wishlistIds,true)?'solid':'regular'?> fa-heart"></i></button></form><?php endif; ?>
                <?php if ($coverUrl !== ''): ?>
                  <img class="cover-photo" src="<?=dock_h($coverUrl)?>" alt="Capa de <?=dock_h($item['title'])?>" loading="lazy" referrerpolicy="no-referrer" onerror="this.style.display='none';this.nextElementSibling.style.display='block'">
                <?php endif; ?>
                <div class="cover-art" style="<?= $coverUrl !== '' ? 'display:none' : '' ?>"><small><?=dock_h($item['artist'])?></small><?=dock_h($item['title'])?></div>
              </div>
              <div class="record-info">
                <div class="record-artist"><?=dock_h(mb_strtoupper($item['artist'],'UTF-8'))?></div>
                <h3 class="record-title"><?=dock_h($item['title'])?></h3>
                <div class="record-meta mb-2"><?=dock_h($item['genre'] ?: 'Vinil')?> · <?=dock_h((string)$item['release_year'])?> · Condição: <?=dock_h($item['media_condition'] ?: '—')?></div>
                <div class="record-store mb-2"><i class="fa-solid fa-store me-1"></i> <?=dock_h($item['store_name'])?></div>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2"><span class="record-price">R$ <?=number_format((float)$item['price'],2,',','.')?></span><a class="btn btn-sm btn-outline-light rounded-pill" href="loja.php?id=<?=(int)$item['store_id']?>">Ver loja</a></div><?php if ($user && ($user['role'] ?? '') === 'consumer'): ?><a class="btn btn-sm btn-dock w-100 mt-2 rounded-pill" href="solicitar-reserva.php?id=<?=(int)$item['listing_id']?>">Solicitar reserva</a><?php endif; ?>
              </div>
            </article>
          </div>
          <?php endforeach; ?>
        </div>
        <div id="noResults" class="empty-state mt-3 d-none"><i class="fa-solid fa-record-vinyl fs-3 mb-3 d-block"></i>Nenhum disco encontrado. Tente outro termo ou filtro.</div>
        <p class="text-secondary small mt-4 mb-0"><i class="fa-solid fa-circle-info me-1"></i> Os anúncios são publicados pelas próprias lojas. A DOCK conecta consumidores e lojistas, sem intermediar pagamentos.</p>
      </div>
    </section>

    <section id="lojas" class="section-pad pt-0">
      <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-4">
          <div><div class="eyebrow mb-2">Quem mantém a cena viva</div><h2 class="section-title mb-2">Conheça as lojas.</h2><p class="section-subtitle mb-0">Cada loja tem sua curadoria, seus achados e sua própria história.</p></div>
          <a href="cadastro.php" class="btn-dock btn-dock-outline">SOU LOJISTA <i class="fa-solid fa-arrow-right"></i></a>
        </div>
        <div class="row g-3">
          <?php if (!$stores): ?>
            <div class="col-12"><div class="feature-card"><p class="mb-0">Ainda não há lojas cadastradas. Em breve, novos garimpos por aqui.</p></div></div>
          <?php else: foreach ($stores as $store): ?>
            <div class="col-md-4"><article class="store-card">
              <div class="d-flex align-items-center gap-3 mb-3"><div class="store-symbol"><i class="fa-solid fa-record-vinyl"></i></div><div><h3 class="store-name mb-1"><?=dock_h($store['name'])?></h3><span class="record-meta"><?=dock_h($store['specialties'] ?: 'Loja independente')?></span></div></div>
              <p class="store-detail mb-3"><?=dock_h($store['description'] ?: 'Conheça a seleção de discos publicada por esta loja no DOCK.')?></p>
              <div class="d-flex justify-content-between align-items-center"><span class="record-meta"><i class="fa-solid fa-location-dot me-1"></i> <?=dock_h(trim(($store['city']??'').' / '.($store['state']??''),' /') ?: 'Localização não informada')?> · <?= (int)$store['available_count'] ?> disco(s)</span><a href="loja.php?id=<?=(int)$store['id']?>" class="text-white small fw-bold">Ver loja <i class="fa-solid fa-arrow-right ms-1"></i></a></div>
            </article></div>
          <?php endforeach; endif; ?>
        </div>
        
      </div>
    </section>

    <section id="mapa-lojas" class="section-pad pt-0">
      <div class="container">
        <div class="mb-4"><div class="eyebrow mb-2">Garimpos por perto</div><h2 class="section-title mb-2">Encontre lojas no mapa.</h2><p class="section-subtitle mb-0">Explore lojas independentes, conheça sua curadoria e abra seus catálogos.</p></div>
        <div id="dockMap" style="height:440px;border:1px solid var(--dock-line);border-radius:20px;overflow:hidden;background:#19191f"></div>
        <p class="text-secondary small mt-2 mb-0">O mapa mostra lojas que informaram e confirmaram sua localização. Dados cartográficos © OpenStreetMap.</p>
        <?php if (!$stores): ?><p class="text-secondary small mt-3">Ainda não há lojas cadastradas no DOCK.</p><?php endif; ?>
      </div>
    </section>

    <section id="como-funciona" class="section-pad" style="background:rgba(255,255,255,.018); border-top:1px solid var(--dock-line); border-bottom:1px solid var(--dock-line)">
      <div class="container">
        <div class="text-center mb-5"><div class="eyebrow mb-2">Simples assim</div><h2 class="section-title mb-3">Do garimpo ao encontro.</h2><p class="section-subtitle mx-auto mb-0">A DOCK aproxima quem procura discos de quem mantém lojas independentes. A negociação continua diretamente com o vendedor.</p></div>
        <div class="row g-4">
          <div class="col-md-4"><div class="feature-card"><span class="steps-number mb-4">01</span><h3>Explore o catálogo</h3><p>Pesquise por artista, álbum, estilo ou loja e descubra anúncios publicados por diferentes vendedores.</p></div></div>
          <div class="col-md-4"><div class="feature-card"><span class="steps-number mb-4">02</span><h3>Salve o que procura</h3><p>Monte sua lista de desejos e acompanhe os discos que quer encontrar durante seus próximos garimpos.</p></div></div>
          <div class="col-md-4"><div class="feature-card"><span class="steps-number mb-4">03</span><h3>Converse com a loja</h3><p>Entre em contato ou solicite uma reserva. A confirmação e o pagamento são combinados diretamente com a loja.</p></div></div>
        </div>
      </div>
    </section>

    <section class="section-pad">
      <div class="container">
        <div class="cta-panel text-center">
          <div class="eyebrow mb-3">Sua próxima descoberta começa aqui</div>
          <h2 class="section-title mb-3">Tem espaço para todo tipo de coleção.</h2>
          <p class="section-subtitle mx-auto mb-4">Encontre discos, conheça lojas independentes e ajude a fortalecer quem mantém a cultura do vinil em movimento.</p>
          <div class="d-flex flex-wrap gap-3 justify-content-center"><a href="#catalogo" class="btn-dock">COMEÇAR A GARIMPAR</a><a href="cadastro.php" class="btn-dock btn-dock-outline">CRIAR MINHA CONTA</a></div>
        </div>
      </div>
    </section>
  </main>

  <footer class="py-5">
    <div class="container">
      <div class="row gy-4 align-items-center">
        <div class="col-md-5"><a class="navbar-brand text-white" href="#">DOCK<span class="brand-dot">.</span></a><p class="text-secondary small mt-2 mb-0">O garimpo digital de discos independentes.</p></div>
        <div class="col-md-7 d-flex flex-wrap justify-content-md-end gap-4"><a class="footer-link" href="#catalogo">Catálogo</a><a class="footer-link" href="#lojas">Lojas</a><a class="footer-link" href="#como-funciona">Como funciona</a><a class="footer-link" href="login.php">Entrar</a></div>
      </div>
      <hr class="border-secondary border-opacity-25 my-4">
      <div class="d-flex flex-column flex-sm-row justify-content-between gap-2 text-secondary" style="font-size:.7rem"><span>© 2026 DOCK. Todos os direitos reservados.</span><span>Conectando colecionadores e lojas independentes.</span></div>
    </div>
  </footer>

  <div class="modal fade" id="recordModal" tabindex="-1" aria-labelledby="recordModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content bg-dark border-secondary">
      <div class="modal-header border-secondary"><h5 class="modal-title fw-bold" id="recordModalTitle">Interesse no disco</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button></div>
      <div class="modal-body"><p id="recordModalText" class="text-secondary"></p><p class="small mb-0">Entre em contato com a loja para confirmar disponibilidade, condições e formas de pagamento. A negociação acontece diretamente com o vendedor.</p></div>
      <div class="modal-footer border-secondary"><a href="login.php" class="btn-dock">ENTRAR PARA CONTINUAR</a><button type="button" class="btn btn-outline-light rounded-pill" data-bs-dismiss="modal">Fechar</button></div>
    </div></div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
  <script>
    const dockStores = <?=json_encode($mapStores, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT)?>;
    const mapElement = document.getElementById('dockMap');
    if (mapElement && window.L) {
      const map = L.map('dockMap').setView([-23.70, -46.41], 10);
      L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {maxZoom:19, attribution:'&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'}).addTo(map);
      const bounds = [];
      dockStores.forEach(store => {
        const lat = Number(store.latitude), lng = Number(store.longitude);
        if (!Number.isFinite(lat) || !Number.isFinite(lng)) return;
        const marker = L.marker([lat,lng]).addTo(map);
        const city = [store.city,store.state].filter(Boolean).join(' / ');
        const popup = `<strong>${escapeDock(store.name)}</strong><br>${escapeDock(city)}<br><a href="loja.php?id=${Number(store.id)}">Ver loja e catálogo</a>`;
        marker.bindPopup(popup); bounds.push([lat,lng]);
      });
      if (bounds.length) map.fitBounds(bounds, {padding:[35,35], maxZoom:13});
      setTimeout(() => map.invalidateSize(), 200);
    }
    function escapeDock(value){return String(value ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));}
  </script>
  <script>
    // Busca e filtros do catálogo demonstrativo.
    const searchInput = document.getElementById('recordSearch');
    const sortSelect = document.getElementById('sortRecords');
    const recordGrid = document.getElementById('recordGrid');
    const noResults = document.getElementById('noResults');
    const storeFilter = document.getElementById('storeFilter');
    const minPrice = document.getElementById('minPrice');
    const maxPrice = document.getElementById('maxPrice');
    const genreButtons = [...document.querySelectorAll('[data-genre]')];
    let activeGenre = 'all';

    function filterRecords() {
      const query = (searchInput?.value || '').trim().toLocaleLowerCase('pt-BR');
      const cards = [...(recordGrid?.querySelectorAll('.record-item') || [])];
      cards.forEach(card => {
        const matchesText = card.dataset.title.toLocaleLowerCase('pt-BR').includes(query);
        const matchesGenre = activeGenre === 'all' || card.dataset.genre === activeGenre;
        const selectedStore = storeFilter?.value || 'all';
        const matchesStore = selectedStore === 'all' || card.dataset.store === selectedStore;
        const price = Number(card.dataset.price);
        const min = minPrice?.value === '' ? 0 : Number(minPrice.value);
        const max = maxPrice?.value === '' ? Infinity : Number(maxPrice.value);
        const matchesPrice = price >= min && price <= max;
        card.classList.toggle('d-none', !(matchesText && matchesGenre && matchesStore && matchesPrice));
      });
      if (noResults) noResults.classList.toggle('d-none', cards.some(card => !card.classList.contains('d-none')));
      const visible = cards.filter(card => !card.classList.contains('d-none'));
      const mode = sortSelect?.value || 'featured';
      visible.sort((a, b) => {
        if (mode === 'price-asc') return Number(a.dataset.price) - Number(b.dataset.price);
        if (mode === 'price-desc') return Number(b.dataset.price) - Number(a.dataset.price);
        if (mode === 'title') return a.dataset.title.localeCompare(b.dataset.title, 'pt-BR');
        return 0;
      }).forEach(card => recordGrid.appendChild(card));
    }
    searchInput?.addEventListener('input', filterRecords);
    sortSelect?.addEventListener('change', filterRecords);
    storeFilter?.addEventListener('change', filterRecords);
    minPrice?.addEventListener('input', filterRecords);
    maxPrice?.addEventListener('input', filterRecords);
    genreButtons.forEach(button => button.addEventListener('click', () => {
      genreButtons.forEach(item => item.classList.remove('active'));
      button.classList.add('active');
      activeGenre = button.dataset.genre;
      filterRecords();
    }));

    // Lista de desejos local para demonstrar a interação antes da integração com MySQL.
    document.querySelectorAll('[data-favorite]').forEach(button => {
      const key = `dock-wishlist-${button.dataset.favorite}`;
      const saved = localStorage.getItem(key) === '1';
      button.classList.toggle('active', saved);
      button.querySelector('i').className = saved ? 'fa-solid fa-heart' : 'fa-regular fa-heart';
      button.addEventListener('click', () => {
        const active = button.classList.toggle('active');
        localStorage.setItem(key, active ? '1' : '0');
        button.querySelector('i').className = active ? 'fa-solid fa-heart' : 'fa-regular fa-heart';
      });
    });

    const recordModal = new bootstrap.Modal(document.getElementById('recordModal'));
    document.querySelectorAll('[data-reserve]').forEach(button => {
      button.addEventListener('click', () => {
        document.getElementById('recordModalTitle').textContent = button.dataset.reserve;
        document.getElementById('recordModalText').textContent = `Você demonstrou interesse em "${button.dataset.reserve}". Faça login para continuar.`;
        recordModal.show();
      });
    });
  </script>
</body>
</html>
