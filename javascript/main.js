// ════════════════════════════════════════
// SFMS - main.js
// ════════════════════════════════════════

// ── Tab Switch ────────────────────────────────
function showTab(tabName) {
  document.querySelectorAll('.tab-content').forEach(function(t){ t.classList.remove('active'); });
  document.querySelectorAll('.tab-btn').forEach(function(b){ b.classList.remove('active'); });
  document.getElementById(tabName).classList.add('active');
  var btn = document.querySelector('[data-tab="' + tabName + '"]');
  if (btn) btn.classList.add('active');
}

// ── Auto-hide alerts after 4 seconds ─────────
document.addEventListener('DOMContentLoaded', function(){
  document.querySelectorAll('.alert').forEach(function(el){
    setTimeout(function(){
      el.style.transition = 'opacity 0.5s';
      el.style.opacity = '0';
      setTimeout(function(){ el.remove(); }, 500);
    }, 4000);
  });
});

// ── Toggle password show/hide ─────────────────
function togglePassword(inputId, el) {
  var inp = document.getElementById(inputId);
  if (!inp) return;
  if (inp.type === 'password') { inp.type = 'text';     el.textContent = '🙈'; }
  else                         { inp.type = 'password'; el.textContent = '👁️'; }
}

// ── Helpers ───────────────────────────────────
function isValidEmail(e){ return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(e); }

function showError(id, msg){
  var inp = document.getElementById(id);
  if (!inp) return;
  inp.classList.add('input-error');
  var d = document.createElement('span');
  d.className = 'error-msg';
  d.textContent = msg;
  inp.parentNode.appendChild(d);
}

function clearErrors(){
  document.querySelectorAll('.input-error').forEach(function(e){ e.classList.remove('input-error'); });
  document.querySelectorAll('.error-msg').forEach(function(e){ e.remove(); });
}

// ── Login Validation ──────────────────────────
function validateLogin(){
  clearErrors();
  var email = document.getElementById('login_email');
  var pass  = document.getElementById('login_password');
  var ok    = true;
  if (!email || email.value.trim() === ''){ showError('login_email','Email is required'); ok=false; }
  else if (!isValidEmail(email.value.trim())){ showError('login_email','Enter a valid email'); ok=false; }
  if (!pass || pass.value.trim() === ''){ showError('login_password','Password is required'); ok=false; }
  return ok;
}

// ── Register Validation ───────────────────────
function validateRegister(){
  clearErrors();
  var ok = true;
  var name  = document.getElementById('reg_name');
  var email = document.getElementById('reg_email');
  var pass  = document.getElementById('reg_password');
  var conf  = document.getElementById('reg_confirm');

  if (!name  || name.value.trim()==='') { showError('reg_name','Full name is required'); ok=false; }
  if (!email || email.value.trim()==='') { showError('reg_email','Email is required'); ok=false; }
  else if (!isValidEmail(email.value.trim())) { showError('reg_email','Enter a valid email'); ok=false; }
  if (!pass  || pass.value.trim()==='') { showError('reg_password','Password is required'); ok=false; }
  else if (pass.value.length < 6) { showError('reg_password','Minimum 6 characters'); ok=false; }
  if (!conf  || conf.value.trim()==='') { showError('reg_confirm','Please confirm password'); ok=false; }
  else if (pass && pass.value !== conf.value) { showError('reg_confirm','Passwords do not match'); ok=false; }
  return ok;
}

// ── Confirm before delete/reject ──────────────
function confirmAction(msg){
  return confirm(msg || 'Are you sure?');
}

// ── Print receipt ─────────────────────────────
function printReceipt(){
  window.print();
}