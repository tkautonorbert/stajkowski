// Menu mobilne (INSTRUKCJA pkt 3): aria-expanded, zamykanie po wyborze, Esc.
(function(){
  var b=document.querySelector('.burger'),m=document.getElementById('mnav');
  if(!b||!m)return;
  function set(o){b.setAttribute('aria-expanded',o?'true':'false');m.classList.toggle('is-open',o);b.setAttribute('aria-label',o?'Zamknij menu':'Otwórz menu');}
  b.addEventListener('click',function(){set(b.getAttribute('aria-expanded')!=='true');});
  m.addEventListener('click',function(e){if(e.target.closest('a'))set(false);});
  document.addEventListener('keydown',function(e){if(e.key==='Escape'&&b.getAttribute('aria-expanded')==='true'){set(false);b.focus();}});
})();

// Przyciski „Umów konsultację” -> formularz #kontakt (płynnie, z poszanowaniem prefers-reduced-motion).
(function(){
  var target=document.getElementById('kontakt');
  if(!target)return;
  var reduce=window.matchMedia&&window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  document.addEventListener('click',function(e){
    var a=e.target.closest&&e.target.closest('a[href$="#kontakt"]');
    if(!a||e.defaultPrevented||e.button!==0||e.metaKey||e.ctrlKey||e.shiftKey)return;
    e.preventDefault();
    target.scrollIntoView({behavior:reduce?'auto':'smooth',block:'start'});
    if(history.replaceState)history.replaceState(null,'','#kontakt');
    var f=document.getElementById('cf-name');
    if(f)setTimeout(function(){f.focus({preventScroll:true});},reduce?0:450);
  });
})();

// Formularz kontaktowy: walidacja i wysyłka fetch(); bez JS działa zwykły POST do /kontakt.php.
(function(){
  var form=document.getElementById('cform');
  if(!form||!window.fetch||!window.FormData)return;
  var t0=Date.now(),status=document.getElementById('cf-status'),btn=form.querySelector('button[type=submit]');
  var IG='https://www.instagram.com/kacper.stajkowski/';
  var MSG={imie:'Wpisz imię.',email:'Wpisz poprawny adres e-mail.',telefon:'Wpisz poprawny numer telefonu albo zostaw pole puste.',wiadomosc:'Napisz kilka słów wiadomości.',info:'Potwierdź, że znasz informację o danych.'};
  var IDS={imie:'cf-name',email:'cf-email',telefon:'cf-phone',wiadomosc:'cf-msg',info:'cf-ok'};
  function setErr(name,msg){
    var el=document.getElementById(IDS[name]),er=document.getElementById(IDS[name]+'-err');
    if(!el||!er)return;
    er.textContent=msg||'';
    if(msg)el.setAttribute('aria-invalid','true');else el.removeAttribute('aria-invalid');
  }
  function show(kind,text,withIg){
    status.className='cform__status is-'+kind;
    status.textContent=text;
    if(withIg){
      status.appendChild(document.createTextNode(' '));
      var a=document.createElement('a');a.href=IG;a.rel='noopener';a.textContent='Napisz na Instagramie: @kacper.stajkowski';
      status.appendChild(a);
      if(text.indexOf('zdrowiu')<0)status.appendChild(document.createTextNode('. Nie wysyłaj tam informacji o zdrowiu ani wyników badań.'));
    }
    status.focus({preventScroll:true});
    status.scrollIntoView({block:'nearest'});
  }
  function check(){
    var errs={},v=function(n){return (form.elements[n].value||'').trim();};
    if(!v('imie'))errs.imie=MSG.imie;
    if(!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v('email')))errs.email=MSG.email;
    if(v('telefon')&&!/^[0-9 +()\-]{6,20}$/.test(v('telefon')))errs.telefon=MSG.telefon;
    if(v('wiadomosc').length<5)errs.wiadomosc=MSG.wiadomosc;
    if(!form.elements.info.checked)errs.info=MSG.info;
    return errs;
  }
  form.addEventListener('input',function(e){if(e.target.getAttribute('aria-invalid')){var n=e.target.name;var c=check();setErr(n,c[n]);}});
  form.addEventListener('submit',function(e){
    e.preventDefault();
    Object.keys(IDS).forEach(function(n){setErr(n,'');});
    var errs=check(),names=Object.keys(errs);
    if(names.length){
      names.forEach(function(n){setErr(n,errs[n]);});
      show('err','Popraw zaznaczone pola i wyślij ponownie.');
      document.getElementById(IDS[names[0]]).focus();
      return;
    }
    form.elements.t.value=String(Math.round((Date.now()-t0)/1000));
    btn.disabled=true;var lbl=btn.textContent;btn.textContent='Wysyłam…';
    fetch(form.action,{method:'POST',body:new FormData(form),headers:{'Accept':'application/json'},credentials:'same-origin'})
      .then(function(r){return r.json().catch(function(){return {ok:false,error:'server'};});})
      .then(function(d){
        if(d&&d.ok){form.reset();show('ok',d.message||'Dziękuję! Wiadomość wysłana. Odpiszę na podany e-mail.');return;}
        if(d&&d.error==='inactive'){show('info',d.message||'Formularz będzie aktywny wkrótce.',true);return;}
        if(d&&d.fields){Object.keys(d.fields).forEach(function(n){setErr(n,d.fields[n]);});}
        show('err',(d&&d.message)||'Nie udało się wysłać wiadomości. Spróbuj ponownie za chwilę.',!(d&&d.fields));
      })
      .catch(function(){show('err','Brak połączenia. Spróbuj ponownie za chwilę.',true);})
      .then(function(){btn.disabled=false;btn.textContent=lbl;});
  });
})();
