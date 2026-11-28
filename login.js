// Client-side checks for the login and signup forms.
// The server re-checks everything, so this is only for faster feedback.
document.querySelectorAll('.auth-form').forEach(function (form) {
  var errorBox = form.parentElement.querySelector('.error');

  form.addEventListener('submit', function (event) {
    var mode = form.dataset.mode;
    var username = form.username.value.trim();
    var password = form.password.value;
    var message = '';

    if (!username || !password) {
      message = 'Fill in all fields.';
    } else if (mode === 'signup') {
      if (!/^[A-Za-z0-9_]{3,50}$/.test(username)) {
        message = 'Username must be 3–50 letters, numbers or underscores.';
      } else if (password.length < 8) {
        message = 'Password must be at least 8 characters.';
      } else if (password !== form.confirm.value) {
        message = 'Passwords do not match.';
      }
    }

    if (message) {
      event.preventDefault();
      errorBox.textContent = message;
      errorBox.style.display = 'block';
    }
  });
});
