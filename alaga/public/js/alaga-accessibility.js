(function () {
  var root = document.documentElement;
  var sizes = [100, 112, 124];
  var storedSize = Number(localStorage.getItem('alaga-font-size'));
  var size = sizes.indexOf(storedSize) === -1 ? sizes[0] : storedSize;
  var contrast = localStorage.getItem('alaga-high-contrast') === 'true';

  function applyPreferences() {
    root.style.fontSize = size + '%';
    root.classList.toggle('high-contrast', contrast);
    document.querySelectorAll('[data-font-smaller]').forEach(function (button) {
      button.disabled = size === sizes[0];
    });
    document.querySelectorAll('[data-font-larger]').forEach(function (button) {
      button.disabled = size === sizes[sizes.length - 1];
    });
    document.querySelectorAll('[data-contrast-toggle]').forEach(function (button) {
      button.setAttribute('aria-pressed', String(contrast));
    });
    localStorage.setItem('alaga-font-size', String(size));
    localStorage.setItem('alaga-high-contrast', String(contrast));
  }

  document.querySelectorAll('[data-font-smaller]').forEach(function (button) {
    button.addEventListener('click', function () {
      size = sizes[Math.max(0, sizes.indexOf(size) - 1)];
      applyPreferences();
    });
  });
  document.querySelectorAll('[data-font-larger]').forEach(function (button) {
    button.addEventListener('click', function () {
      size = sizes[Math.min(sizes.length - 1, sizes.indexOf(size) + 1)];
      applyPreferences();
    });
  });
  document.querySelectorAll('[data-contrast-toggle]').forEach(function (button) {
    button.addEventListener('click', function () {
      contrast = !contrast;
      applyPreferences();
    });
  });

  applyPreferences();
})();
