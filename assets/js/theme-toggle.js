// assets/js/theme-toggle.js - Universal Theme Toggle for ZOVIO
(function() {
  function applyTheme(theme) {
    document.documentElement.setAttribute('data-theme', theme);
    try {
      localStorage.setItem('zovio_theme', theme);
    } catch(e) {}
    
    // Update all theme toggle button icons
    document.querySelectorAll('.theme-toggle-btn i, #themeToggleBtn i, #themeToggleIcon').forEach(function(icon) {
      if (theme === 'dark') {
        icon.className = 'bi bi-sun-fill text-warning';
      } else {
        icon.className = 'bi bi-moon-stars-fill text-dark';
      }
    });
  }

  // Initial immediate application before rendering to prevent flash
  var saved = 'light';
  try {
    saved = localStorage.getItem('zovio_theme') || 'light';
  } catch(e) {}
  applyTheme(saved);

  // Bind to buttons on DOM ready
  document.addEventListener('DOMContentLoaded', function() {
    applyTheme(localStorage.getItem('zovio_theme') || 'light');
    
    document.querySelectorAll('.theme-toggle-btn, #themeToggleBtn').forEach(function(btn) {
      btn.addEventListener('click', function(e) {
        e.preventDefault();
        var current = document.documentElement.getAttribute('data-theme') || 'light';
        var next = (current === 'dark') ? 'light' : 'dark';
        applyTheme(next);
      });
    });
  });

  window.toggleZovioTheme = function() {
    var current = document.documentElement.getAttribute('data-theme') || 'light';
    var next = (current === 'dark') ? 'light' : 'dark';
    applyTheme(next);
  };
})();
