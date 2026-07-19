(function () {
	'use strict';

	document.addEventListener('DOMContentLoaded', function () {
		if (
			typeof AdminMenuMarkerFavorites === 'undefined' ||
			!Array.isArray(AdminMenuMarkerFavorites.ids) ||
			!AdminMenuMarkerFavorites.ids.length
		) {
			return;
		}

		var adminMenu = document.getElementById('adminmenu');
		if (!adminMenu || document.getElementById('amm-favorites-panel')) {
			return;
		}

		var panel = document.createElement('li');
		panel.id = 'amm-favorites-panel';
		panel.setAttribute('role', 'group');

		var title = document.createElement('div');
		title.className = 'amm-favorites-title';
		title.textContent = AdminMenuMarkerFavorites.title || 'Pinned';
		panel.appendChild(title);

		var list = document.createElement('div');
		list.className = 'amm-favorites-list';

		AdminMenuMarkerFavorites.ids.forEach(function (id) {
			var source = document.getElementById(id);
			if (!source) {
				return;
			}

			var sourceLink = source.querySelector(':scope > a');
			var sourceLabel = source.querySelector(':scope > a .wp-menu-name');
			var sourceIcon = source.querySelector(':scope > a .wp-menu-image');

			if (!sourceLink || !sourceLabel) {
				return;
			}

			var link = document.createElement('a');
			link.className = 'amm-favorite-link';
			link.href = sourceLink.href;
			link.title = sourceLabel.textContent.trim();

			var icon = document.createElement('span');
			icon.className = 'amm-favorite-icon';

			if (sourceIcon) {
				Array.prototype.forEach.call(sourceIcon.classList, function (className) {
					if (className.indexOf('dashicons-') === 0) {
						icon.classList.add(className);
					}
				});
			}

			var label = document.createElement('span');
			label.className = 'amm-favorite-label';
			label.textContent = sourceLabel.textContent.trim();

			link.appendChild(icon);
			link.appendChild(label);
			list.appendChild(link);
		});

		if (!list.children.length) {
			return;
		}

		panel.appendChild(list);

		var firstMenuItem = adminMenu.querySelector('li:not(#collapse-menu)');
		if (firstMenuItem) {
			adminMenu.insertBefore(panel, firstMenuItem);
		} else {
			adminMenu.appendChild(panel);
		}
	});
}());
