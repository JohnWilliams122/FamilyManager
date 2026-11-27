(()=>{
  const isApple=/iPhone|iPad|iPod/i.test(navigator.userAgent)||(navigator.platform==='MacIntel'&&navigator.maxTouchPoints>1);
  const installed=window.navigator.standalone===true||window.matchMedia('(display-mode: standalone)').matches;
  if(!isApple||installed||localStorage.getItem('fm-ios-install-dismissed')==='1')return;
  window.addEventListener('load',()=>{
    const banner=document.createElement('aside');
    banner.className='ios-install-banner';
    banner.setAttribute('role','status');
    banner.innerHTML='<span class="ios-install-icon">FM</span><div><strong>Install Family Manager</strong><small>Tap Share, then Add to Home Screen.</small></div><button type="button" aria-label="Dismiss install instructions">×</button>';
    banner.querySelector('button').addEventListener('click',()=>{localStorage.setItem('fm-ios-install-dismissed','1');banner.remove();});
    document.body.appendChild(banner);
  },{once:true});
})();
