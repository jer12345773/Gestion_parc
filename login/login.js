
// Affiche un message d'erreur transmis via l'URL (?error=...) au chargement
window.addEventListener('DOMContentLoaded', function () {
  const params = new URLSearchParams(window.location.search);
  const error = params.get('error');
  if (error) {
    const banner = document.getElementById('errorBanner');
    banner.textContent = decodeURIComponent(error);
    banner.style.display = 'block';
  }
});

// Validation avant envoi
document.getElementById('loginForm').addEventListener('submit', function (e) {
  const email = document.getElementById('email').value.trim();
  const password = document.getElementById('password').value.trim();
  const errorMsg = document.getElementById('errorMsg');
  errorMsg.textContent = '';

  const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

  if (!emailRegex.test(email)) {
    e.preventDefault();
    errorMsg.textContent = "Adresse email invalide.";
    return;
  }
  if (password.length < 4) {
    e.preventDefault();
    errorMsg.textContent = "Le mot de passe est trop court.";
    return;
  }
});