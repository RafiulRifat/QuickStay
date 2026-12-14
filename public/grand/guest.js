const trigger = document.querySelector('#menu-button');
trigger?.addEventListener('click', () => {
    const open = document.querySelector('#hotel-menu').classList.toggle('opened');
    trigger.setAttribute('aria-expanded',String(open));
});
const gallery = [...document.querySelectorAll('#gallery a, a[data-gallery]')];
const dialog = document.querySelector('#gallery-view');
let index=0;
function showPhoto(i) {
    index=(i+gallery.length)%gallery.length;
    const link=gallery[index];
    const image=dialog.querySelector('img');
    image.src=link.href;
    image.alt=link.querySelector('img').alt;
}
gallery.forEach((link,i)=>link.addEventListener('click',event=>{
    if (!dialog.showModal) return;
    event.preventDefault();
    showPhoto(i);
    dialog.showModal();
}));
dialog?.addEventListener('click',event=>{
    if (event.target.matches('[data-close]') || event.target===dialog) dialog.close();
    if (event.target.dataset.step) showPhoto(index+Number(event.target.dataset.step));
});
dialog?.addEventListener('keydown',event=>{
    if (event.key==='ArrowLeft') showPhoto(index-1);
    if (event.key==='ArrowRight') showPhoto(index+1);
});

if ('serviceWorker' in navigator && window.isSecureContext) {
    navigator.serviceWorker.register('/hotel-sw.js').catch(()=>{ /* Core pages work without installation. */ });
}
