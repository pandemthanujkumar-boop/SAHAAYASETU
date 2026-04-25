// ========== js/benefits.js ==========
async function fetchSchemes() {
  try {
    const res = await fetch('../data/schemes.json');
    const schemes = await res.json();
    return schemes;
  } catch(e) { return []; }
}

function renderSchemeList(containerId, filter = 'all') {
  fetchSchemes().then(schemes => {
    const container = document.getElementById(containerId);
    if(!container) return;
    let filtered = schemes;
    if(filter !== 'all') filtered = schemes.filter(s => s.category === filter);
    container.innerHTML = filtered.map(s => `
      <div class="scheme-card">
        <i class="fas ${s.icon || 'fa-hand-holding-heart'} scheme-icon"></i>
        <h3>${s.name}</h3>
        <p>${s.description}</p>
        <div class="scheme-tag">${s.eligibility}</div>
        <button class="btn-small btn-primary apply-scheme-btn" data-id="${s.id}">Apply Now</button>
      </div>
    `).join('');
    document.querySelectorAll('.apply-scheme-btn').forEach(btn => {
      btn.addEventListener('click', (e) => { alert('Application submitted! (Demo)'); });
    });
  });
}