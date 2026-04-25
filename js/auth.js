// ========== js/auth.js ==========
// Authentication handling (mock)
const MOCK_USERS_KEY = 'sahaay_users';

function registerUser(name, email, phone, password) {
  let users = JSON.parse(localStorage.getItem(MOCK_USERS_KEY) || '[]');
  if(users.find(u => u.email === email)) return { success: false, message: 'User already exists' };
  const newUser = { id: Date.now(), name, email, phone, password: btoa(password), role: 'worker' };
  users.push(newUser);
  localStorage.setItem(MOCK_USERS_KEY, JSON.stringify(users));
  loginUser(email, password); // auto login after reg
  return { success: true };
}

function loginUser(email, password) {
  const users = JSON.parse(localStorage.getItem(MOCK_USERS_KEY) || '[]');
  const user = users.find(u => u.email === email && atob(u.password) === password);
  if(user) {
    localStorage.setItem('sahaay_session', JSON.stringify({ id: user.id, name: user.name, email: user.email, role: user.role }));
    return { success: true };
  }
  return { success: false, message: 'Invalid credentials' };
}

function logoutUser() {
  localStorage.removeItem('sahaay_session');
  window.location.href = '../index.html';
}

function isLoggedIn() {
  return !!localStorage.getItem('sahaay_session');
}

function getCurrentUser() {
  const session = localStorage.getItem('sahaay_session');
  return session ? JSON.parse(session) : null;
}