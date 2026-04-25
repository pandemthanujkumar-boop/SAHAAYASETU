// ========== js/map.js ==========
// mock nearby locations visualization
function initNearbyMap() {
  const container = document.getElementById('nearby-map');
  if(container) {
    container.innerHTML = `<div style="background:#e9ecef; border-radius:20px; padding:40px; text-align:center">
      <i class="fas fa-map-marked-alt" style="font-size:48px; color:var(--primary)"></i>
      <p>📍 Nearby Skill Centers: 2km away | Ration Shop: 500m | Job mela: 15th May</p>
      <button class="btn-primary btn" onclick="alert('Live location enabled (demo)')">Find nearest resources</button>
    </div>`;
  }
}