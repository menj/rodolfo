(function () {
	'use strict';

	if (typeof window.inlineEditPost === 'undefined') {
		return;
	}

	var originalEdit = window.inlineEditPost.edit;
	window.inlineEditPost.edit = function (id) {
		originalEdit.apply(this, arguments);

		var postId = parseInt(typeof id === 'object' ? this.getId(id) : id, 10);
		if (!postId) {
			return;
		}

		var row = document.getElementById('post-' + postId);
		var editRow = document.getElementById('edit-' + postId);
		if (!row || !editRow) {
			return;
		}

		var badge = row.querySelector('.tk-unlist-state');
		var checkbox = editRow.querySelector('input[name="rodolfo_unlisted"]');
		if (badge && checkbox) {
			checkbox.checked = badge.getAttribute('data-unlisted') === '1';
		}
	};
})();
