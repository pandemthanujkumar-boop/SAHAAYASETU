// ========== js/dashboard.js ==========
function loadDashboardStats() {
  const user = getCurrentUser();
  if(!user) return;
  document.getElementById('welcome-name').innerText = user.name;
  // Mock stats
  document.getElementById('schemes-applied').innerText = '3';
  document.getElementById('jobs-nearby').innerText = '12';
  document.getElementById('support-tickets').innerText = '1';
}