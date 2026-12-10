// Smooth page exit before navigating
document.addEventListener('click', e => {
  const a = e.target.closest('a[href]');
  if (!a || a.target || a.href.startsWith('tel:') || e.metaKey || e.ctrlKey) return;
  if (a.origin !== location.origin) return;
  e.preventDefault(); document.body.classList.add('leaving');
  setTimeout(() => location.href = a.href, 220);
});
window.addEventListener('pageshow', () => document.body.classList.remove('leaving'));

// Photo preview on register form
const input = document.getElementById('photoInput');
if (input) input.addEventListener('change', () => {
  const f = input.files[0]; if (f) document.getElementById('preview').src = URL.createObjectURL(f);
});

// QR code, print and share on pet page
const qr = document.getElementById('qr');
if (qr && window.QRCode) new QRCode(qr, { text: location.href.split('&')[0], width: 192, height: 192 });
document.getElementById('printBtn')?.addEventListener('click', () => window.print());
document.getElementById('shareBtn')?.addEventListener('click', async () => {
  const url = location.href.split('&')[0];
  if (navigator.share) navigator.share({ title: document.title, url });
  else { await navigator.clipboard.writeText(url); alert('Link copied'); }
});

// Search submits after typing pause
const search = document.querySelector('.search input');
let t; search?.addEventListener('input', () => { clearTimeout(t); t = setTimeout(() => search.form.submit(), 600); });
