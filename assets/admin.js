/* Lean Banners — редактор зоны: добавить/убрать/перетащить баннер, выбор из медиатеки. */
jQuery(function ($) {
	var $rows = $('.lb-rows'), next = $rows.children().length;

	function renumber() {
		$rows.children('.lb-row').each(function (i) {
			$(this).find('[name^="banners["]').each(function () {
				this.name = this.name.replace(/^banners\[[^\]]*\]/, 'banners[' + i + ']');
			});
		});
	}

	$rows.sortable({ handle: '.lb-handle', update: renumber });

	$('.lb-add').on('click', function () {
		$rows.append($('#tmpl-lb-row').html().replace(/__i__/g, next++));
		renumber();
	});

	$rows.on('click', '.lb-remove', function () {
		$(this).closest('.lb-row').remove();
		renumber();
	});

	$rows.on('change', '.lb-image', function () {
		var $r = $(this).closest('.lb-row'), v = this.value.trim();
		$r.find('.lb-id').val(0);
		$r.find('.lb-preview').html(v ? $('<img alt="">').attr('src', v) : '');
	});

	$rows.on('click', '.lb-pick', function () {
		var $r = $(this).closest('.lb-row');
		var frame = wp.media({ title: 'Картинка баннера', library: { type: 'image' }, multiple: false, button: { text: 'Выбрать' } });
		frame.on('select', function () {
			var a = frame.state().get('selection').first().toJSON();
			$r.find('.lb-image').val(a.url);
			$r.find('.lb-id').val(a.id);
			$r.find('.lb-preview').html($('<img alt="">').attr('src', a.url));
			var $alt = $r.find('[name$="[alt]"]');
			if (!$alt.val() && a.alt) $alt.val(a.alt);
		});
		frame.open();
	});

	$('.lean-banners-del').on('click', function (e) {
		if (!confirm('Удалить зону? Там, где она вставлена, баннеры пропадут.')) e.preventDefault();
	});
});
