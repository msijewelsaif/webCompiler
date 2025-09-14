// Fade-in animation
document.querySelector('.animate-fadeIn')?.classList.add('opacity-0');
setTimeout(() => {
  document.querySelector('.animate-fadeIn')?.classList.remove('opacity-0');
}, 50);

// Show / Hide Password
function togglePassword(id) {
  let field = document.getElementById(id);
  field.type = field.type === "password" ? "text" : "password";
}

// Password Strength Meter
function checkStrength(password) {
  let strengthBar = document.getElementById("strength-bar");
  let strengthText = document.getElementById("strength-text");
  let strength = 0;

  if (password.length >= 6) strength++;
  if (/[A-Z]/.test(password)) strength++;
  if (/[0-9]/.test(password)) strength++;
  if (/[^a-zA-Z0-9]/.test(password)) strength++;

  switch (strength) {
    case 0:
      strengthBar.style.width = "0%";
      strengthText.innerText = "";
      break;
    case 1:
      strengthBar.style.width = "25%";
      strengthBar.style.background = "red";
      strengthText.innerText = "Weak";
      strengthText.style.color = "red";
      break;
    case 2:
      strengthBar.style.width = "50%";
      strengthBar.style.background = "orange";
      strengthText.innerText = "Medium";
      strengthText.style.color = "orange";
      break;
    case 3:
      strengthBar.style.width = "75%";
      strengthBar.style.background = "yellow";
      strengthText.innerText = "Strong";
      strengthText.style.color = "white";
      break;
    case 4:
      strengthBar.style.width = "100%";
      strengthBar.style.background = "green";
      strengthText.innerText = "Very Strong";
      strengthText.style.color = "green";
      break;
  }
}
