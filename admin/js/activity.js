(function () {
	'use strict';

	function iconClasses(source, fallback) {
		var classes = ['amm-activity-icon', 'dashicons-before', fallback];
		if (!source) { return classes; }
		var sourceIcon = source.querySelector(':scope > a .wp-menu-image');
		if (!sourceIcon) { return classes; }
		Array.prototype.forEach.call(sourceIcon.classList, function (name) {
			if (name.indexOf('dashicons-') === 0 && name !== 'dashicons-before') {
				classes = ['amm-activity-icon', 'dashicons-before', name];
			}
		});
		return classes;
	}

	function createPanel(adminMenu, id, titleText, items, fallbackIcon, showCount) {
		if (!items.length || document.getElementById(id)) { return null; }
		var panel = document.createElement('li');
		panel.id = id;
		panel.className = 'amm-activity-panel';
		panel.setAttribute('role', 'group');
		var title = document.createElement('div');
		title.className = 'amm-activity-title';
		title.textContent = titleText;
		panel.appendChild(title);
		var list = document.createElement('div');
		list.className = 'amm-activity-list';
		items.forEach(function (item) {
			var source = document.getElementById(item.menu_id);
			var link = document.createElement('a');
			link.className = 'amm-activity-link';
			link.href = item.url;
			link.title = item.label;
			var icon = document.createElement('span');
			icon.className = iconClasses(source, fallbackIcon).join(' ');
			var label = document.createElement('span');
			label.className = 'amm-activity-label';
			label.textContent = item.label;
			link.appendChild(icon);
			link.appendChild(label);
			if (showCount && item.count) {
				var count = document.createElement('span');
				count.className = 'amm-activity-count';
				count.textContent = item.count + '×';
				link.appendChild(count);
			}
			list.appendChild(link);
		});
		panel.appendChild(list);
		return panel;
	}

	function insertPanels(adminMenu) {
		var anchor = document.getElementById('amm-favorites-panel');
		var frequent = createPanel(adminMenu, 'amm-frequent-panel', AdminMenuMarkerActivity.frequentTitle, AdminMenuMarkerActivity.frequentItems || [], 'dashicons-chart-bar', true);
		var recent = createPanel(adminMenu, 'amm-recent-panel', AdminMenuMarkerActivity.recentTitle, AdminMenuMarkerActivity.recentItems || [], 'dashicons-clock', false);
		[frequent, recent].forEach(function (panel) {
			if (!panel) { return; }
			if (anchor && anchor.nextSibling) { adminMenu.insertBefore(panel, anchor.nextSibling); }
			else if (anchor) { adminMenu.appendChild(panel); }
			else {
				var first = adminMenu.querySelector('li:not(#collapse-menu)');
				if (first) { adminMenu.insertBefore(panel, first); } else { adminMenu.appendChild(panel); }
			}
			anchor = panel;
		});
	}

	function track(adminMenu) {
		adminMenu.addEventListener('click', function (event) {
			var link = event.target.closest('li.menu-top > a');
			if (!link || link.closest('#amm-favorites-panel, .amm-activity-panel')) { return; }
			var item = link.closest('li.menu-top');
			var label = link.querySelector('.wp-menu-name');
			if (!item || !item.id || !label || !link.href) { return; }
			var body = new URLSearchParams();
			body.append('action', 'admin_menu_marker_track_activity');
			body.append('nonce', AdminMenuMarkerActivity.nonce);
			body.append('menu_id', item.id);
			body.append('label', label.textContent.trim());
			body.append('url', link.href);
			if (navigator.sendBeacon) {
				navigator.sendBeacon(AdminMenuMarkerActivity.ajaxUrl, new Blob([body.toString()], {type:'application/x-www-form-urlencoded; charset=UTF-8'}));
			} else {
				fetch(AdminMenuMarkerActivity.ajaxUrl, {method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded; charset=UTF-8'},body:body.toString(),keepalive:true});
			}
		});
	}

	document.addEventListener('DOMContentLoaded', function () {
		if (typeof AdminMenuMarkerActivity === 'undefined') { return; }
		var adminMenu = document.getElementById('adminmenu');
		if (!adminMenu) { return; }
		insertPanels(adminMenu);
		track(adminMenu);
	});
}());
