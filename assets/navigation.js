document.addEventListener('DOMContentLoaded', function () {
  var toggle = document.querySelector('.menu-toggle');
  var navigation = document.querySelector('#primary-nav');
  if (!toggle || !navigation) return;
  toggle.addEventListener('click', function () {
    var isOpen = navigation.classList.toggle('is-open');
    toggle.setAttribute('aria-expanded', String(isOpen));
    toggle.textContent = isOpen ? '×' : '☰';
  });
});

// Enhance ordinary WordPress submenus without interfering with Max Mega Menu.
document.addEventListener('DOMContentLoaded', function () {
  if (document.body.classList.contains('nexora-has-megamenu')) return;
  var menu = document.querySelector('#primary-nav .portal-nav');
  if (!menu) return;
  var parents = menu.querySelectorAll('li.menu-item-has-children');
  Array.prototype.forEach.call(parents, function (item, index) {
    var submenu = Array.prototype.find.call(item.children, function (child) {
      return child.classList.contains('sub-menu');
    });
    var link = Array.prototype.find.call(item.children, function (child) {
      return child.tagName === 'A';
    });
    if (!submenu || !link) return;
    var button = document.createElement('button');
    var id = 'nexora-submenu-' + index;
    submenu.id = id;
    button.type = 'button';
    button.className = 'submenu-toggle';
    button.setAttribute('aria-controls', id);
    button.setAttribute('aria-expanded', 'false');
    button.setAttribute('aria-label', (menu.getAttribute('data-submenu-label') || 'Toggle submenu for') + ' ' + link.textContent.trim());
    button.textContent = '▾';
    link.insertAdjacentElement('afterend', button);
    item.classList.add('submenu-ready');
    button.addEventListener('click', function () {
      var open = button.getAttribute('aria-expanded') === 'true';
      button.setAttribute('aria-expanded', String(!open));
      item.classList.toggle('submenu-open', !open);
    });
    item.addEventListener('keydown', function (event) {
      if (event.key === 'Escape' && item.classList.contains('submenu-open')) {
        event.stopPropagation();
        item.classList.remove('submenu-open');
        button.setAttribute('aria-expanded', 'false');
        button.focus();
      }
    });
  });
  document.addEventListener('click', function (event) {
    if (menu.contains(event.target)) return;
    Array.prototype.forEach.call(menu.querySelectorAll('.submenu-open'), function (item) {
      item.classList.remove('submenu-open');
      var button = item.querySelector(':scope > .submenu-toggle');
      if (button) button.setAttribute('aria-expanded', 'false');
    });
  });
});
