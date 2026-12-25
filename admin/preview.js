
document.getElementById('menuToggle')?.addEventListener('click', () => {
  document.getElementById('sidebar').classList.toggle('open');
});
// Close sidebar on mobile when clicking outside
document.addEventListener('click', (e) => {
  const sidebar = document.getElementById('sidebar');
  const toggle = document.getElementById('menuToggle');
  if (sidebar && toggle && window.innerWidth <= 900 && sidebar.classList.contains('open')) {
    if (!sidebar.contains(e.target) && !toggle.contains(e.target)) {
      sidebar.classList.remove('open');
    }
  }
});

const reset = document.querySelector('[data-reset-form]');
if (reset && /^#[a-f0-9]{64}$/.test(location.hash)) {
  reset.elements.token.value = location.hash.slice(1);
  history.replaceState(null,'',location.pathname);
}
document.querySelectorAll('[data-confirm]').forEach(button=>button.addEventListener('click',event=>{
 if(!confirm(button.dataset.confirm)) event.preventDefault();
}));
document.querySelectorAll('[data-copy]').forEach(button=>button.addEventListener('click',async()=>{
 try {await navigator.clipboard.writeText(new URL(button.dataset.copy, location.href).href); button.textContent='Copied';}
 catch {button.textContent='Right-click the setup link to copy it';}
}));
