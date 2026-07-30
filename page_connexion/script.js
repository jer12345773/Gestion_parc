document.getElementById('togglePassword').addEventListener('click', function () {
  const passwordInput = document.getElementById('password');
  const eyeOpen = document.getElementById('eyeOpen');
  const eyeClosed = document.getElementById('eyeClosed');

  if (passwordInput.type === 'password') {
    passwordInput.type = 'text';
    eyeOpen.style.visibility = 'hidden';
    eyeClosed.style.visibility = 'visible';
  } else {
    passwordInput.type = 'password';
    eyeOpen.style.visibility = 'visible';
    eyeClosed.style.visibility = 'hidden';
  }
});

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
