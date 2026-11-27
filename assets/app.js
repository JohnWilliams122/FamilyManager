if('serviceWorker'in navigator)window.addEventListener('load',()=>navigator.serviceWorker.register('/fm/sw.js'));
document.querySelector('#copyOcado')?.addEventListener('click',async e=>{const lines=[...document.querySelectorAll('.list-row:not(.done)[data-ocado]')].map(x=>x.dataset.ocado);await navigator.clipboard.writeText(lines.join('\n'));e.currentTarget.textContent='Copied';setTimeout(()=>e.currentTarget.textContent='Copy for Ocado',1600)});
document.querySelector('#menuButton')?.addEventListener('click',()=>document.querySelector('.sidebar')?.classList.toggle('open'));
const memberFilters=[...document.querySelectorAll('[data-member-filter]')];
if(memberFilters.length){
  let hiddenMembers=[];
  try{hiddenMembers=JSON.parse(localStorage.getItem('fmHiddenMembers')||'[]').map(String)}catch(e){hiddenMembers=[]}
  const applyMemberFilters=()=>{
    document.querySelectorAll('[data-member]').forEach(event=>{event.hidden=hiddenMembers.includes(String(event.dataset.member))});
    memberFilters.forEach(button=>{const visible=!hiddenMembers.includes(String(button.dataset.memberFilter));button.classList.toggle('active',visible);button.setAttribute('aria-pressed',visible?'true':'false')});
    try{localStorage.setItem('fmHiddenMembers',JSON.stringify(hiddenMembers))}catch(e){}
  };
  memberFilters.forEach(button=>button.addEventListener('click',()=>{const id=String(button.dataset.memberFilter);hiddenMembers=hiddenMembers.includes(id)?hiddenMembers.filter(item=>item!==id):[...hiddenMembers,id];applyMemberFilters()}));
  applyMemberFilters();
}
const wishFilters=[...document.querySelectorAll('[data-wish-filter]')];
wishFilters.forEach(button=>button.addEventListener('click',()=>{
  const filter=button.dataset.wishFilter;
  wishFilters.forEach(item=>item.classList.toggle('active',item===button));
  document.querySelectorAll('[data-wish-card]').forEach(card=>{const tags=(card.dataset.wishTags||'').split('|');card.hidden=filter!=='all'&&!tags.includes(filter)});
  document.querySelectorAll('[data-wish-owner]').forEach(panel=>{panel.hidden=![...panel.querySelectorAll('[data-wish-card]')].some(card=>!card.hidden)});
}));
