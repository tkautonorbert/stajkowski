// Menu mobilne (INSTRUKCJA pkt 3): aria-expanded, zamykanie po wyborze, Esc.
(function(){
  var b=document.querySelector('.burger'),m=document.getElementById('mnav');
  if(!b||!m)return;
  function set(o){b.setAttribute('aria-expanded',o?'true':'false');m.classList.toggle('is-open',o);b.setAttribute('aria-label',o?'Zamknij menu':'Otwórz menu');}
  b.addEventListener('click',function(){set(b.getAttribute('aria-expanded')!=='true');});
  m.addEventListener('click',function(e){if(e.target.closest('a'))set(false);});
  document.addEventListener('keydown',function(e){if(e.key==='Escape'&&b.getAttribute('aria-expanded')==='true'){set(false);b.focus();}});
})();
