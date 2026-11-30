<?php
/**
 * Visualizador de fotos dos eventos (usado por checkin.php e eventos_finalizados.php).
 * Incluir ao final da página, antes do footer.
 *
 * Uso em cada galeria:
 *   <div class="ck-fotos" data-gf-grupo>
 *     <a href="uploads/eventos/x.jpg" data-gf-src="uploads/eventos/x.jpg"><img ...></a>
 *   </div>
 * O atributo data-gf-grupo isola a navegação entre fotos do mesmo evento.
 */
?>
<style>
.gf-viewer{position:fixed;inset:0;z-index:10000;background:rgba(0,0,0,.94);
  display:none;flex-direction:column;align-items:center;justify-content:center;gap:.75rem;
  padding:calc(env(safe-area-inset-top) + 12px) 12px calc(env(safe-area-inset-bottom) + 12px)}
.gf-viewer.aberto{display:flex}
.gf-oculto{display:none!important}
.gf-img{display:block;width:auto;height:auto;max-width:100%;
  max-height:calc(100vh - 120px);
  max-height:calc(100dvh - 120px - env(safe-area-inset-top) - env(safe-area-inset-bottom));
  object-fit:contain;border-radius:6px;background:#111;touch-action:pan-y}
.gf-bar{display:flex;align-items:center;justify-content:center;gap:1.2rem;color:#fff;flex-wrap:wrap}
.gf-btn{background:rgba(255,255,255,.14);color:#fff;border:1px solid rgba(255,255,255,.35);
  border-radius:50%;width:44px;height:44px;font-size:1.5rem;line-height:1;cursor:pointer;
  display:flex;align-items:center;justify-content:center;padding:0}
.gf-btn:active{background:rgba(255,255,255,.3)}
.gf-fechar{position:absolute;top:calc(env(safe-area-inset-top) + 10px);right:12px;
  font-size:1rem;width:38px;height:38px}
.gf-contador{font-size:.95rem;font-variant-numeric:tabular-nums;min-width:4.5rem;text-align:center}
</style>

<div class="gf-viewer" id="gfViewer" role="dialog" aria-modal="true" aria-hidden="true"
     aria-label="Fotos do evento">
  <button type="button" class="gf-btn gf-fechar" id="gfFechar" aria-label="Fechar (Esc)">✕</button>
  <img class="gf-img" id="gfImg" alt="Foto do evento">
  <div class="gf-bar">
    <button type="button" class="gf-btn gf-nav" id="gfAntes" aria-label="Foto anterior">‹</button>
    <span class="gf-contador" id="gfContador"></span>
    <button type="button" class="gf-btn gf-nav" id="gfDepois" aria-label="Próxima foto">›</button>
  </div>
</div>

<script>
(function () {
  'use strict';
  var viewer = document.getElementById('gfViewer');
  if (!viewer) return;
  var img = document.getElementById('gfImg');
  var contador = document.getElementById('gfContador');
  var antes = document.getElementById('gfAntes');
  var depois = document.getElementById('gfDepois');
  var fecharBtn = document.getElementById('gfFechar');
  var fotos = [], atual = 0, overflowAntes = '', gatilho = null;

  function mostrar(i) {
    if (!fotos.length) return;
    atual = (i + fotos.length) % fotos.length;
    img.src = fotos[atual];
    img.alt = 'Foto ' + (atual + 1) + ' de ' + fotos.length;
    contador.textContent = (atual + 1) + ' / ' + fotos.length;
  }

  function abrir(lista, i) {
    if (!lista.length) return;
    fotos = lista;
    overflowAntes = document.body.style.overflow;
    document.body.style.overflow = 'hidden';
    var sozinha = lista.length < 2;
    antes.classList.toggle('gf-oculto', sozinha);
    depois.classList.toggle('gf-oculto', sozinha);
    contador.classList.toggle('gf-oculto', sozinha);
    viewer.classList.add('aberto');
    viewer.setAttribute('aria-hidden', 'false');
    mostrar(i);
    fecharBtn.focus();
  }

  function fecharViewer() {
    viewer.classList.remove('aberto');
    viewer.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = overflowAntes;
    img.removeAttribute('src');
    if (gatilho && gatilho.focus) gatilho.focus();
  }

  document.addEventListener('click', function (ev) {
    var alvo = ev.target && ev.target.closest ? ev.target.closest('[data-gf-src]') : null;
    if (!alvo) return;
    ev.preventDefault();
    var grupo = alvo.closest('[data-gf-grupo]') || document;
    var itens = grupo.querySelectorAll('[data-gf-src]');
    var lista = [], indice = 0;
    for (var i = 0; i < itens.length; i++) {
      lista.push(itens[i].getAttribute('data-gf-src'));
      if (itens[i] === alvo) indice = i;
    }
    gatilho = alvo;
    abrir(lista, indice);
  });

  antes.addEventListener('click', function () { mostrar(atual - 1); });
  depois.addEventListener('click', function () { mostrar(atual + 1); });
  fecharBtn.addEventListener('click', fecharViewer);
  viewer.addEventListener('click', function (ev) {
    if (ev.target === viewer) fecharViewer();
  });

  document.addEventListener('keydown', function (ev) {
    if (!viewer.classList.contains('aberto')) return;
    if (ev.key === 'Escape') { ev.preventDefault(); fecharViewer(); }
    else if (ev.key === 'ArrowLeft') { ev.preventDefault(); mostrar(atual - 1); }
    else if (ev.key === 'ArrowRight') { ev.preventDefault(); mostrar(atual + 1); }
  });

  var tx = 0, ty = 0;
  viewer.addEventListener('touchstart', function (ev) {
    if (ev.touches.length !== 1) return;
    tx = ev.touches[0].clientX;
    ty = ev.touches[0].clientY;
  }, {passive: true});
  viewer.addEventListener('touchend', function (ev) {
    if (!ev.changedTouches.length || !viewer.classList.contains('aberto')) return;
    if (ev.target.closest && ev.target.closest('.gf-btn')) return;
    var dx = ev.changedTouches[0].clientX - tx;
    var dy = ev.changedTouches[0].clientY - ty;
    if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy) * 1.4) {
      mostrar(dx < 0 ? atual + 1 : atual - 1);
    }
  }, {passive: true});
})();
</script>
