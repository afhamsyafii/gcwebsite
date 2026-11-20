document.querySelectorAll('form[data-website-message]').forEach(form => {
  const button = form.querySelector('button[type="submit"]');
  const initial = button.innerHTML;
  form.addEventListener('submit', () => { button.disabled = true; button.textContent = 'Submitting…'; });
  window.addEventListener('pageshow', () => { button.disabled = false; button.innerHTML = initial; });
});
