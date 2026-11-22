<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Upsolve the Flag - Dashboard</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="style.css">
</head>
<body>

<header>
  <div class="nav">
    <a class="logo" href="#dashboard">
      <span class="logo-mark"><svg width="16" height="16" viewBox="0 0 24 24" fill="#fff"><path d="M5 3v18h2v-7h11l-2-4 2-4H7V3z"/></svg></span>
      <span><b>UPSOLVE</b><small>THE FLAG</small></span>
    </a>
    <nav aria-label="Navigasi utama">
      <a href="#dashboard" aria-current="page"><svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>Dashboard</a>
      <a href="#scoreboard"><svg viewBox="0 0 24 24"><path d="M3 20h18M5 20V12M10 20V6M15 20v-9M20 20V9"/></svg>Scoreboard</a>
      <a href="#history"><svg viewBox="0 0 24 24"><path d="M3 12a9 9 0 1 0 3-6.7L3 8M3 3v5h5M12 7v5l3 2"/></svg>Submission History</a>
    </nav>
    <div class="profile">
      <button id="profileBtn" aria-haspopup="true" aria-expanded="false" aria-label="Menu profil">
        <svg viewBox="0 0 34 34" fill="none" stroke="#27c3e6" stroke-width="2.2"><path d="M17 3 5 8v8c0 8 5.5 13 12 15 6.500-2 12-7 12-15V8z"/><circle cx="17" cy="14" r="4"/><path d="M9.500 24c1.500-4 5-5 7.500-5s6 1 7.500 5"/></svg>
      </button>
      <div class="menu" id="menu" role="menu">
        <a href="#profile" role="menuitem"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M5 5l2 2M17 17l2 2M19 5l-2 2M7 17l-2 2"/></svg>My Profile</a>
        <a href="#teams" role="menuitem"><svg viewBox="0 0 24 24"><circle cx="9" cy="8" r="3"/><circle cx="17" cy="9" r="2.500"/><path d="M3 20c0-4 3-6 6-6s6 2 6 6M15 15c3 0 6 1.500 6 5"/></svg>My Teams</a>
        <a href="#signout" role="menuitem" class="out"><svg viewBox="0 0 24 24"><path d="M9 4H5v16h4M16 8l4 4-4 4M20 12H9"/></svg>Sign Out</a>
      </div>
    </div>
  </div>
</header>

<main>
  <div class="toolbar">
    <label class="search">
      <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
      <input id="q" type="search" placeholder="Find events name..." aria-label="Cari nama event">
    </label>
    <div class="select">
      <svg viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg>
      <select id="sortPop" aria-label="Urutkan berdasarkan popularitas">
        <option value="">Sort by popularity</option>
        <option value="desc">Most players</option>
        <option value="asc">Fewest players</option>
      </select>
    </div>
    <div class="select">
      <svg viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg>
      <select id="sortYear" aria-label="Urutkan berdasarkan tahun">
        <option value="">Sort by year</option>
        <option value="desc">Newest first</option>
        <option value="asc">Oldest first</option>
      </select>
    </div>
  </div>

  <section class="grid" id="grid" aria-live="polite"></section>
</main>

<footer><div>© 2026 Upsolve the Flag. All rights reserved.</div></footer>

<script>
const EVENTS = [
  {id:1,name:"Hacktrace Independence Day Competition 2024",img:"hacktrace.png",players:272,year:2024,start:"Mon, 08 Jun 2024, 09: 00 GMT+07:00",end:"Mon, 15 Jun 2024, 09: 00 GMT+07:00"},
  {id:2,name:"Hacktrace Independence Day Competition 2025",img:"HIDC.png",players:272,year:2025,start:"Fri, 15 Aug 2025, 08: 00 GMT+07:00",end:"Sun, 22 Aug 2025, 08: 00 GMT+07:00"},
  {id:3,name:"COMPFEST 18",img:"flag.png",players:272,year:2026,start:"Sat, 29 Aug 2026, 23:59 WIB",end:"Sat, 5 Sep 2026, 23:59 WIB"},
  {id:4,name:"Hacktrace Independence Day Competition 2024",img:"hacktrace.png",players:272,year:2024,start:"Mon, 08 Jun 2024, 09: 00 GMT+07:00",end:"Mon, 15 Jun 2024, 09: 00 GMT+07:00"},
  {id:5,name:"Hacktrace Independence Day Competition 2025",img:"HIDC.png",players:272,year:2025,start:"Fri, 15 Aug 2025, 08: 00 GMT+07:00",end:"Sun, 22 Aug 2025, 08: 00 GMT+07:00"},
  {id:6,name:"COMPFEST 18",img:"flag.png",players:272,year:2026,start:"Sat, 29 Aug 2026, 23:59 WIB",end:"Sat, 5 Sep 2026, 23:59 WIB"}
];

const ARTS = {
  hacktrace:`<svg class="art" viewBox="0 0 420 200" preserveAspectRatio="xMidYMid slice"><defs><linearGradient id="h" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#1c2a6b"/><stop offset="1" stop-color="#5a1d3a"/></linearGradient></defs><rect width="420" height="200" fill="url(#h)"/><path d="M40 40l40-14 40 14v50c0 25-20 40-40 48-20-8-40-23-40-48z" fill="#2a7fff" opacity=".55"/><text x="215" y="82" text-anchor="middle" font-family="Inter,sans-serif" font-weight="800" font-size="20" fill="#fff">HACKTRACE INDEPENDENCE DAY</text><text x="215" y="108" text-anchor="middle" font-family="Inter,sans-serif" font-weight="800" font-size="22" fill="#fff">COMPETITION 2024</text><rect x="90" y="150" width="240" height="30" fill="#d3262f"/><text x="210" y="170" text-anchor="middle" font-family="Inter,sans-serif" font-weight="700" font-size="11" fill="#fff">HACKING COMPETITION IN INDONESIA</text></svg>`,
  hidc:`<svg class="art" viewBox="0 0 420 200" preserveAspectRatio="xMidYMid slice"><defs><linearGradient id="d" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#0d1a4a"/><stop offset="1" stop-color="#0a0f26"/></linearGradient></defs><rect width="420" height="200" fill="url(#d)"/><text x="210" y="95" text-anchor="middle" font-family="Inter,sans-serif" font-weight="800" font-size="64" fill="#fff" letter-spacing="2">HIDC25</text><path d="M120 112h180l-22 40h-136z" fill="#1b6fe0"/><rect x="150" y="118" width="120" height="8" fill="#fff"/><rect x="150" y="126" width="120" height="8" fill="#d3262f"/></svg>`,
  flag:`<svg class="art" viewBox="0 0 420 200" preserveAspectRatio="xMidYMid slice"><rect width="420" height="200" fill="#18213a"/><line x1="330" y1="30" x2="250" y2="170" stroke="#b3202c" stroke-width="7" stroke-linecap="round"/><path d="M120 85c35-30 70 18 125-20l30 20c-25 40-60 55-110 55z" fill="#d3262f"/><path d="M185 70l22-10 22 10v22c0 14-10 22-22 27-12-5-22-13-22-27z" fill="#8f1b24" stroke="#ff8d95" stroke-width="2"/><rect x="198" y="82" width="18" height="14" rx="2" fill="#ffc9cd"/></svg>`
};

const I = {
  users:'<svg viewBox="0 0 24 24"><circle cx="9" cy="8" r="3"/><circle cx="17" cy="9" r="2.500"/><path d="M3 20c0-4 3-6 6-6s6 2 6 6M15 15c3 0 6 1.500 6 5"/></svg>',
  start:'<svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="6" rx="2"/><rect x="3" y="14" width="18" height="6" rx="2"/><path d="M7 7h2M7 17h2M13 7h4M13 17h4"/></svg>',
  end:'<svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="6" rx="2"/><rect x="3" y="14" width="18" height="6" rx="2"/><path d="M5 5l14 14M5 19L19 5" /></svg>',
  ext:'<svg viewBox="0 0 24 24"><path d="M14 4h6v6M20 4l-9 9M18 14v5H5V6h5"/></svg>',
  doc:'<svg viewBox="0 0 24 24"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/></svg>'
};

const grid = document.getElementById('grid');
const q = document.getElementById('q');
const sortPop = document.getElementById('sortPop');
const sortYear = document.getElementById('sortYear');

function esc(s){return s.replace(/[&<>"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]))}

function render(){
  let list = EVENTS.filter(e => e.name.toLowerCase().includes(q.value.trim().toLowerCase()));
  if (sortYear.value) list.sort((a,b)=> sortYear.value==='asc' ? a.year-b.year : b.year-a.year);
  else if (sortPop.value) list.sort((a,b)=> sortPop.value==='asc' ? a.players-b.players : b.players-a.players);

  if (!list.length){ grid.innerHTML = '<p class="empty">Tidak ada event yang cocok. Coba kata kunci lain.</p>'; return; }

  grid.innerHTML = list.map(e => `
    <article class="card">
      <div class="thumb"><img src="img/${e.img}" alt="${esc(e.name)}"><span class="players">${I.users}${e.players} players joined</span></div>
      <h2>${esc(e.name)}</h2>
      <div class="row"><span class="ico start">${I.start}</span><div><b>Starts</b><small>${e.start}</small></div></div>
      <div class="row"><span class="ico end">${I.end}</span><div><b>Ends</b><small>${e.end}</small></div></div>
      <div class="actions">
        <button class="btn primary" data-go="details" data-id="${e.id}">View Details ${I.ext}</button>
        <button class="btn ghost" data-go="writeup" data-id="${e.id}">View Write Up ${I.doc}</button>
      </div>
    </article>`).join('');
}

[q, sortPop, sortYear].forEach(el => el.addEventListener('input', render));

sortPop.addEventListener('change', () => { if (sortPop.value) sortYear.value=''; render(); });
sortYear.addEventListener('change', () => { if (sortYear.value) sortPop.value=''; render(); });


grid.addEventListener('click', ev => {
  const b = ev.target.closest('button[data-go]');
  if (!b) return;
  console.log(b.dataset.go, 'event id:', b.dataset.id);
});

// Dropdown profile
const pBtn = document.getElementById('profileBtn'), menu = document.getElementById('menu');
function setMenu(open){ menu.classList.toggle('open', open); pBtn.setAttribute('aria-expanded', open); }
pBtn.addEventListener('click', e => { e.stopPropagation(); setMenu(!menu.classList.contains('open')); });
document.addEventListener('click', () => setMenu(false));
document.addEventListener('keydown', e => { if (e.key==='Escape') setMenu(false); });

render();
</script>
</body>
</html>
