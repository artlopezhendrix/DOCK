<?php
require_once __DIR__ . '/app/config/database.php';
require_once __DIR__ . '/app/helpers/auth.php';
require_once __DIR__ . '/app/helpers/layout.php';
require_role('store');
$user = current_user();
$stmt = $pdo->prepare('SELECT * FROM stores WHERE user_id=:id LIMIT 1');
$stmt->execute(['id'=>$user['id']]); $store = $stmt->fetch();
if (!$store) exit('Perfil de loja não encontrado.');
$error = '';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf();
    $data = [
        'name'=>trim($_POST['store_name']??''),
        'description'=>trim($_POST['description']??''),
        'phone'=>trim($_POST['phone']??''),
        'instagram'=>trim($_POST['instagram']??''),
        'address'=>trim($_POST['address']??''),
        'city'=>trim($_POST['city']??''),
        'state'=>strtoupper(substr(trim($_POST['state']??''),0,2)),
        'specialties'=>trim($_POST['specialties']??''),
        'latitude'=>($_POST['latitude']??'')!=='' ? (float)$_POST['latitude'] : null,
        'longitude'=>($_POST['longitude']??'')!=='' ? (float)$_POST['longitude'] : null
    ];
    if ($data['name']==='') $error='O nome da loja é obrigatório.';
    elseif (($data['latitude']===null) !== ($data['longitude']===null)) $error='Selecione a localização completa no mapa.';
    elseif ($data['latitude']!==null && ($data['latitude'] < -90 || $data['latitude'] > 90 || $data['longitude'] < -180 || $data['longitude'] > 180)) $error='As coordenadas informadas são inválidas.';
    else {
        $stmt=$pdo->prepare('UPDATE stores SET name=:name,description=:description,phone=:phone,instagram=:instagram,address=:address,city=:city,state=:state,specialties=:specialties,latitude=:latitude,longitude=:longitude WHERE id=:id');
        $stmt->execute($data+['id'=>$store['id']]);
        flash('Perfil da loja atualizado com sucesso.');
        header('Location: painel-lojista.php'); exit;
    }
    $store = array_merge($store,$data);
}
page_start('Editar loja');
?>
<div class="row justify-content-center"><div class="col-lg-8"><div class="panel p-4 p-lg-5">
<h1 class="section-title">Perfil da loja</h1><p class="muted mb-4">Essas informações ajudam os consumidores a conhecer seu negócio.</p>
<?php if($error): ?><div class="alert alert-danger"><?=e($error)?></div><?php endif; ?>
<form method="post"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>">
<div class="mb-3"><label class="form-label">Nome da loja *</label><input class="form-control" name="store_name" required value="<?=e($store['name'])?>"></div>
<div class="mb-3"><label class="form-label">Descrição</label><textarea class="form-control" name="description" rows="4"><?=e($store['description'])?></textarea></div>
<div class="row"><div class="col-md-6 mb-3"><label class="form-label">Telefone / WhatsApp</label><input class="form-control" name="phone" value="<?=e($store['phone'])?>"></div><div class="col-md-6 mb-3"><label class="form-label">Instagram</label><input class="form-control" name="instagram" value="<?=e($store['instagram'])?>"></div></div>
<div class="mb-3"><label class="form-label">Endereço</label><input class="form-control" name="address" value="<?=e($store['address'])?>"></div>
<div class="row"><div class="col-md-8 mb-3"><label class="form-label">Cidade</label><input class="form-control" name="city" value="<?=e($store['city'])?>"></div><div class="col-md-4 mb-3"><label class="form-label">Estado (UF)</label><input class="form-control" maxlength="2" name="state" value="<?=e($store['state'])?>"></div></div>
<div class="mb-3"><label class="form-label">Especialidades</label><input class="form-control" name="specialties" placeholder="Ex.: Jazz, rock, MPB, soul" value="<?=e($store['specialties'])?>"></div>
<div class="mb-2"><label class="form-label">Localização no mapa</label><p class="muted small">Preencha endereço, cidade e estado. Depois clique em “Localizar endereço” ou marque o ponto correto diretamente no mapa.</p>
<button type="button" class="btn btn-outline-light btn-sm mb-3" id="geocodeButton">Localizar endereço</button><span id="mapStatus" class="muted small ms-2"></span>
<div id="storeLocationMap" style="height:300px;border-radius:14px;overflow:hidden;border:1px solid #ffffff25"></div>
<input type="hidden" name="latitude" id="latitude" value="<?=e($store['latitude']??'')?>"><input type="hidden" name="longitude" id="longitude" value="<?=e($store['longitude']??'')?>">
<small class="muted d-block mt-2" id="coordinatesText"> <?php if($store['latitude']!==null && $store['longitude']!==null): ?>Localização salva. Você pode arrastar o marcador para ajustar.<?php else: ?>Nenhuma localização selecionada.<?php endif; ?></small></div>
<div class="mb-4"></div>
<button class="btn btn-wine">Salvar alterações</button> <a class="btn btn-outline-light" href="painel-lojista.php">Cancelar</a>
</form></div></div></div>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script>
(() => {
 const latInput=document.getElementById('latitude'), lngInput=document.getElementById('longitude');
 const status=document.getElementById('mapStatus'), coords=document.getElementById('coordinatesText');
 const initialLat=parseFloat(latInput.value), initialLng=parseFloat(lngInput.value);
 const map=L.map('storeLocationMap').setView(Number.isFinite(initialLat)&&Number.isFinite(initialLng)?[initialLat,initialLng]:[-23.70,-46.41], Number.isFinite(initialLat)&&Number.isFinite(initialLng)?16:10);
 L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:19,attribution:'&copy; OpenStreetMap'}).addTo(map);
 let marker=null;
 function setPoint(lat,lng){latInput.value=lat.toFixed(7);lngInput.value=lng.toFixed(7);if(marker){marker.setLatLng([lat,lng]);}else{marker=L.marker([lat,lng],{draggable:true}).addTo(map);marker.on('dragend',()=>{const p=marker.getLatLng();latInput.value=p.lat.toFixed(7);lngInput.value=p.lng.toFixed(7);coords.textContent=`Localização selecionada: ${p.lat.toFixed(5)}, ${p.lng.toFixed(5)}. Arraste o marcador para ajustar.`;});}coords.textContent=`Localização selecionada: ${lat.toFixed(5)}, ${lng.toFixed(5)}. Arraste o marcador para ajustar.`;}
 if(Number.isFinite(initialLat)&&Number.isFinite(initialLng)){setPoint(initialLat,initialLng);}
 map.on('click',e=>setPoint(e.latlng.lat,e.latlng.lng));
 document.getElementById('geocodeButton').addEventListener('click',async()=>{
  const address=[document.querySelector('[name="address"]').value,document.querySelector('[name="city"]').value,document.querySelector('[name="state"]').value,'Brasil'].filter(Boolean).join(', ');
  if(!document.querySelector('[name="address"]').value.trim()||!document.querySelector('[name="city"]').value.trim()){status.textContent='Informe endereço e cidade primeiro.';return;}
  status.textContent='Localizando…';
  try{const url='https://nominatim.openstreetmap.org/search?format=jsonv2&limit=1&countrycodes=br&q='+encodeURIComponent(address);const response=await fetch(url,{headers:{'Accept-Language':'pt-BR'}});if(!response.ok)throw new Error();const results=await response.json();if(!results.length){status.textContent='Endereço não encontrado. Marque o ponto manualmente no mapa.';return;}const lat=Number(results[0].lat),lng=Number(results[0].lon);map.setView([lat,lng],16);setPoint(lat,lng);status.textContent='Endereço localizado. Confira o marcador antes de salvar.';}catch(e){status.textContent='Não foi possível localizar automaticamente. Marque o ponto no mapa.';}
 });
 setTimeout(()=>map.invalidateSize(),150);
})();
</script>
<?php page_end(); ?>
