'use strict';
const el=(tag,klass,text)=>{const x=document.createElement(tag);if(klass)x.className=klass;if(text!==undefined)x.textContent=text;return x};
const emailLink=(name)=>'mailto:contato@sutoorii.com?subject='+encodeURIComponent('Society - '+name);
const money=(c)=>new Intl.NumberFormat('pt-BR',{style:'currency',currency:'BRL',maximumFractionDigits:c%100===0?0:2,minimumFractionDigits:c%100===0?0:2}).format(c/100);
const nav=document.querySelector('#main-nav'),toggle=document.querySelector('.menu-toggle');
toggle.addEventListener('click',()=>{const open=toggle.getAttribute('aria-expanded')!=='true';toggle.setAttribute('aria-expanded',String(open));nav.classList.toggle('open',open)});
nav.querySelectorAll('a').forEach(a=>a.addEventListener('click',()=>{toggle.setAttribute('aria-expanded','false');nav.classList.remove('open')}));
function button(name,isPrimary,txt){const a=el('a',isPrimary?'button primary':'button secondary',txt);a.href=emailLink(name);return a;}
function offer(r){const card=el('article','offer'),desc=el('div'),end=el('div','offer-end'),price=el('strong','',money(r.price_cents));if(r.from)price.prepend(el('small','','A partir de'));desc.append(el('h3','',r.name),el('p','',r.description));const a=el('a','simple-link','Conversar →');a.href=emailLink(r.name);end.append(price,a);card.append(desc,end);return card;}
function plan(r,i){const card=el('article',r.featured?'plan featured':'plan');card.append(el('p','plan-kicker',String(i+1).padStart(2,'0')+' / '+(r.featured?'DESTAQUE':r.name.toUpperCase())),el('h3','',r.name),el('p','',r.description));const price=el('strong','plan-price',money(r.price_cents));if(r.from)price.prepend(el('small','','A partir de '));price.append(el('small','',' /mês'));const ul=el('ul');r.features.forEach(f=>ul.append(el('li','',f)));card.append(price,ul,button(r.name,r.featured,'Tenho interesse →'));return card;}
function profile(r){const a=el('a','profile-card');a.href='https://www.instagram.com/'+encodeURIComponent(r.handle)+'/';a.target='_blank';a.rel='noopener noreferrer';a.setAttribute('aria-label','Abrir @'+r.handle+' no Instagram');const label=el('span','profile-name','@'+r.handle);label.append(el('span','profile-small','Instagram'));a.append(el('span','profile-mark','@'),label,el('span','profile-arrow','→'));return a;}
const strip=document.querySelector('#profile-strip'),controls=document.querySelector('#profile-controls');
controls.querySelectorAll('button').forEach(b=>b.addEventListener('click',()=>strip.scrollBy({left:Number(b.dataset.scroll)*Math.max(220,strip.clientWidth*.8),behavior:matchMedia('(prefers-reduced-motion: reduce)').matches?'instant':'smooth'})));
const validHandle=(h)=>typeof h==='string'&&/^[a-z0-9_](?:[a-z0-9_.]{0,28}[a-z0-9_])?$/.test(h)&&!h.includes('..');
function blank(container,text){container.replaceChildren(el('p','',text));}
fetch('/catalog.php',{headers:{Accept:'application/json'},cache:'no-store'}).then(r=>{if(!r.ok)throw Error('unavailable');return r.json()}).then(d=>{
 if(!Array.isArray(d.offers)||!Array.isArray(d.profiles))throw Error('invalid catalog');
 const rows=d.offers.filter(r=>r&&typeof r.name==='string'&&typeof r.description==='string'&&Number.isSafeInteger(r.price_cents)&&r.price_cents>=0&&Array.isArray(r.features)),av=rows.filter(r=>r.kind==='oneoff'),pl=rows.filter(r=>r.kind==='monthly');
 const one=document.querySelector('#oneoff-list'),plans=document.querySelector('#plan-list');if(av.length)one.replaceChildren(...av.map(offer));else blank(one,'Consulte a equipe para conhecer os serviços disponíveis.');if(pl.length)plans.replaceChildren(...pl.map(plan));else blank(pl,'Consulte a equipe para montar seu pacote.');
 const profiles=d.profiles.filter(r=>r&&validHandle(r.handle));strip.replaceChildren(...profiles.map(profile));document.querySelector('#clients-empty').hidden=profiles.length>0;controls.hidden=profiles.length<2;
}).catch(()=>{document.querySelectorAll('.offer-end strong,.plan-price').forEach(p=>{p.textContent='Sob consulta';p.classList.add('no-price')});const status=document.querySelector('#catalog-status');status.hidden=false;status.textContent='Consulte nossa equipe para confirmar valores e disponibilidade.';});
