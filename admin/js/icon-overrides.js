(function () {
	'use strict';

	function applyIcon(menuId, iconClass) {
		var item = document.getElementById(menuId);
		if (!item || typeof iconClass !== 'string' || iconClass.indexOf('dashicons-') !== 0) {
			return;
		}

		var icon = item.querySelector(':scope > a .wp-menu-image');
		if (!icon) {
			return;
		}

		Array.prototype.slice.call(icon.classList).forEach(function (className) {
			if (className.indexOf('dashicons-') === 0 && className !== 'dashicons-before') {
				icon.classList.remove(className);
			}
		});

		icon.classList.add('dashicons-before');
		icon.classList.add(iconClass);
	}

	document.addEventListener('DOMContentLoaded', function () {
		if (typeof AdminMenuMarkerIcons === 'undefined' || !AdminMenuMarkerIcons.items) {
			return;
		}

		Object.keys(AdminMenuMarkerIcons.items).forEach(function (menuId) {
			applyIcon(menuId, AdminMenuMarkerIcons.items[menuId]);
		});
	});
}());
