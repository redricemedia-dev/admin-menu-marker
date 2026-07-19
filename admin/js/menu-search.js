(function () {
	'use strict';

	document.addEventListener('DOMContentLoaded', function () {
		var adminMenu = document.getElementById('adminmenu');
		if (!adminMenu || document.getElementById('amm-menu-search')) {
			return;
		}

		var container = document.createElement('li');
		container.id = 'amm-menu-search';

		var wrap = document.createElement('div');
		wrap.className = 'amm-menu-search-wrap';

		var input = document.createElement('input');
		input.type = 'search';
		input.autocomplete = 'off';
		input.placeholder = (window.AdminMenuMarkerSearch && AdminMenuMarkerSearch.placeholder) || 'Search menu…';
		input.setAttribute('aria-label', input.placeholder);

		var clear = document.createElement('button');
		clear.type = 'button';
		clear.innerHTML = '&times;';
		clear.hidden = true;
		clear.setAttribute('aria-label', (window.AdminMenuMarkerSearch && AdminMenuMarkerSearch.clear) || 'Clear menu search');

		function filterMenu() {
			var query = input.value.trim().toLocaleLowerCase();
			clear.hidden = !query;

			adminMenu.querySelectorAll(':scope > li').forEach(function (item) {
				if (
					item.id === 'amm-menu-search' ||
					item.id === 'amm-favorites-panel' ||
					item.id === 'collapse-menu' ||
					item.classList.contains('wp-menu-separator')
				) {
					return;
				}

				var label = item.querySelector(':scope > a .wp-menu-name');
				var text = label ? label.textContent.trim().toLocaleLowerCase() : '';
				item.classList.toggle('amm-search-hidden', !!query && text.indexOf(query) === -1);
			});
		}

		input.addEventListener('input', filterMenu);
		input.addEventListener('keydown', function (event) {
			if (event.key === 'Escape') {
				input.value = '';
				filterMenu();
				input.blur();
			}
		});

		clear.addEventListener('click', function () {
			input.value = '';
			filterMenu();
			input.focus();
		});

		wrap.appendChild(input);
		wrap.appendChild(clear);
		container.appendChild(wrap);

		var firstItem = adminMenu.querySelector(':scope > li');
		if (firstItem) {
			adminMenu.insertBefore(container, firstItem);
		} else {
			adminMenu.appendChild(container);
		}
	});
}());
