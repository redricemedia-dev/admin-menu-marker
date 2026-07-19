(function () {
	'use strict';

	function createPanel(adminMenu, items) {
		if (!items.length || document.getElementById('amm-recent-panel')) {
			return;
		}

		var panel = document.createElement('li');
		panel.id = 'amm-recent-panel';
		panel.setAttribute('role', 'group');

		var title = document.createElement('div');
		title.className = 'amm-recent-title';
		title.textContent = AdminMenuMarkerRecent.title || 'Recently used';
		panel.appendChild(title);

		var list = document.createElement('div');
		list.className = 'amm-recent-list';

		items.forEach(function (item) {
			var source = document.getElementById(item.menu_id);
			var link = document.createElement('a');
			link.className = 'amm-recent-link';
			link.href = item.url;
			link.title = item.label;

			var icon = document.createElement('span');
			icon.className = 'amm-recent-icon dashicons-before dashicons-clock';

			if (source) {
				var sourceIcon = source.querySelector(':scope > a .wp-menu-image');
				if (sourceIcon) {
					Array.prototype.forEach.call(sourceIcon.classList, function (className) {
						if (className.indexOf('dashicons-') === 0 && className !== 'dashicons-before') {
							icon.classList.remove('dashicons-clock');
							icon.classList.add(className);
						}
					});
				}
			}

			var label = document.createElement('span');
			label.className = 'amm-recent-label';
			label.textContent = item.label;

			link.appendChild(icon);
			link.appendChild(label);
			list.appendChild(link);
		});

		panel.appendChild(list);

		var favorites = document.getElementById('amm-favorites-panel');
		if (favorites && favorites.nextSibling) {
			adminMenu.insertBefore(panel, favorites.nextSibling);
		} else {
			var firstItem = adminMenu.querySelector('li:not(#collapse-menu)');
			if (firstItem) {
				adminMenu.insertBefore(panel, firstItem);
			} else {
				adminMenu.appendChild(panel);
			}
		}
	}

	function trackClicks(adminMenu) {
		adminMenu.addEventListener('click', function (event) {
			var link = event.target.closest('li.menu-top > a');
			if (!link || link.closest('#amm-favorites-panel, #amm-recent-panel')) {
				return;
			}

			var item = link.closest('li.menu-top');
			var label = link.querySelector('.wp-menu-name');

			if (!item || !item.id || !label || !link.href) {
				return;
			}

			var body = new URLSearchParams();
			body.append('action', 'admin_menu_marker_track_recent');
			body.append('nonce', AdminMenuMarkerRecent.nonce);
			body.append('menu_id', item.id);
			body.append('label', label.textContent.trim());
			body.append('url', link.href);

			if (navigator.sendBeacon) {
				navigator.sendBeacon(
					AdminMenuMarkerRecent.ajaxUrl,
					new Blob([body.toString()], { type: 'application/x-www-form-urlencoded; charset=UTF-8' })
				);
				return;
			}

			fetch(AdminMenuMarkerRecent.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: {
					'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
				},
				body: body.toString(),
				keepalive: true
			});
		});
	}

	document.addEventListener('DOMContentLoaded', function () {
		if (typeof AdminMenuMarkerRecent === 'undefined') {
			return;
		}

		var adminMenu = document.getElementById('adminmenu');
		if (!adminMenu) {
			return;
		}

		createPanel(adminMenu, Array.isArray(AdminMenuMarkerRecent.items) ? AdminMenuMarkerRecent.items : []);
		trackClicks(adminMenu);
	});
}());
