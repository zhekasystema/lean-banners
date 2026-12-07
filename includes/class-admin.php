<?php
/** Админка: меню «Баннеры» — список зон и редактор зоны (баннеры из медиатеки или по адресу, условия показа). */
defined('ABSPATH') || exit;

class Lean_Banners_Admin {

	const PAGE = 'lean-banners';

	public static function cap() {
		return apply_filters('lean_banners_capability', 'edit_theme_options');
	}

	public static function init() {
		add_action('admin_menu', function () {
			add_menu_page('Баннеры', 'Баннеры', self::cap(), self::PAGE, [__CLASS__, 'page'], 'dashicons-images-alt2', 59);
		});
		add_action('admin_enqueue_scripts', function ($hook) {
			if ($hook !== 'toplevel_page_' . self::PAGE) return;
			wp_enqueue_media();
			$u = plugin_dir_url(LEAN_BANNERS_FILE);
			wp_enqueue_style('lean-banners-admin', $u . 'assets/admin.css', [], LEAN_BANNERS_VERSION);
			wp_enqueue_script('lean-banners-admin', $u . 'assets/admin.js', ['jquery', 'jquery-ui-sortable'], LEAN_BANNERS_VERSION, true);
		});
		add_action('admin_post_lean_banners_save', [__CLASS__, 'save']);
		add_action('admin_post_lean_banners_delete', [__CLASS__, 'delete']);
		add_filter('plugin_action_links_' . plugin_basename(LEAN_BANNERS_FILE), function ($l) {
			array_unshift($l, '<a href="' . esc_url(self::url()) . '">Зоны</a>');
			return $l;
		});
	}

	private static function url($args = []) {
		return add_query_arg(array_merge(['page' => self::PAGE], $args), admin_url('admin.php'));
	}

	public static function page() {
		if (!current_user_can(self::cap())) return;
		$slug = sanitize_key($_GET['zone'] ?? '');
		if ($slug || isset($_GET['new'])) self::edit_page($slug);
		else self::list_page();
	}

	private static function notice() {
		$m = ['saved' => 'Зона сохранена.', 'deleted' => 'Зона удалена.', 'exists' => 'Зона с таким кодом уже есть.', 'noslug' => 'Укажите код зоны (латиница, цифры, дефис).'];
		$k = sanitize_key($_GET['msg'] ?? '');
		if (isset($m[$k])) {
			$type = in_array($k, ['exists', 'noslug'], true) ? 'error' : 'success';
			echo '<div class="notice notice-' . $type . ' is-dismissible"><p>' . esc_html($m[$k]) . '</p></div>';
		}
	}

	private static function list_page() {
		$zones = Lean_Banners_Store::zones();
		echo '<div class="wrap"><h1 class="wp-heading-inline">Зоны баннеров</h1> <a class="page-title-action" href="' . esc_url(self::url(['new' => 1])) . '">Добавить зону</a><hr class="wp-header-end">';
		self::notice();
		echo '<p>Зона — место на сайте, где показывается один баннер из нескольких (или все рядом). Вставка: блок «Шорткод» с кодом из таблицы (например, в виджет сайдбара), виджет «Зона баннеров» или <code>&lt;?php echo lean_banners(\'код\'); ?&gt;</code> в теме.</p>';
		echo '<table class="widefat striped lean-banners-zones"><thead><tr><th>Зона</th><th>Шорткод</th><th>Где показывается</th><th>Баннеров</th><th>Ротация</th><th></th></tr></thead><tbody>';
		if (!$zones) echo '<tr><td colspan="6">Зон пока нет.</td></tr>';
		foreach ($zones as $slug => $z) {
			$z = Lean_Banners_Store::normalize($z);
			$on = count(array_filter($z['banners'], fn($b) => $b['active']));
			$del = wp_nonce_url(admin_url('admin-post.php?action=lean_banners_delete&zone=' . $slug), 'lean_banners_delete_' . $slug);
			echo '<tr><td><strong><a href="' . esc_url(self::url(['zone' => $slug])) . '">' . esc_html($z['name'] ?: $slug) . '</a></strong>'
				. ($z['active'] ? '' : ' — <em>выключена</em>') . '</td>'
				. '<td><code>[lean_banners zone="' . esc_html($slug) . '"]</code></td>'
				. '<td>' . esc_html(self::where_text($z)) . '</td>'
				. '<td>' . $on . (count($z['banners']) > $on ? ' из ' . count($z['banners']) : '') . '</td>'
				. '<td>' . (['sequence' => 'по очереди', 'all' => 'все рядом'][$z['mode']] ?? 'случайно') . '</td>'
				. '<td><a href="' . esc_url(self::url(['zone' => $slug])) . '">Изменить</a> | <a class="lean-banners-del" href="' . esc_url($del) . '">Удалить</a></td></tr>';
		}
		echo '</tbody></table></div>';
	}

	private static function where_text(array $z) {
		if ($z['where'] === 'all') return 'везде';
		if ($z['where'] === 'front') return 'на главной';
		if ($z['where'] === 'posts') return 'в статьях';
		$names = array_filter(array_map(fn($id) => ($t = get_category((int) $id)) && !is_wp_error($t) ? $t->name : '', (array) $z['cats']));
		$parts = array_filter([$z['on_archive'] ? 'страница рубрики' : '', $z['on_single'] ? 'статьи' : '']);
		return 'рубрики: ' . ($names ? implode(', ', $names) : '—') . ($z['subcats'] ? ' (с подрубриками)' : '') . '; ' . implode(' и ', $parts);
	}

	private static function edit_page($slug) {
		$z = $slug ? Lean_Banners_Store::get($slug) : null;
		if ($slug && !$z) { echo '<div class="wrap"><p>Зона не найдена.</p></div>'; return; }
		$z = $z ?: Lean_Banners_Store::defaults();
		echo '<div class="wrap lean-banners-edit"><h1>' . ($slug ? 'Зона: ' . esc_html($z['name'] ?: $slug) : 'Новая зона') . '</h1>';
		echo '<p><a href="' . esc_url(self::url()) . '">← Все зоны</a></p>';
		self::notice();
		echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
		wp_nonce_field('lean_banners_save');
		echo '<input type="hidden" name="action" value="lean_banners_save"><input type="hidden" name="orig" value="' . esc_attr($slug) . '">';
		echo '<table class="form-table"><tbody>';
		echo '<tr><th><label for="lb-name">Название</label></th><td><input id="lb-name" class="regular-text" name="name" value="' . esc_attr($z['name']) . '" required></td></tr>';
		echo '<tr><th><label for="lb-slug">Код зоны</label></th><td>'
			. ($slug ? '<code>' . esc_html($slug) . '</code> — шорткод <code>[lean_banners zone="' . esc_html($slug) . '"]</code>'
				: '<input id="lb-slug" name="slug" pattern="[a-z0-9_\-]+" required> <p class="description">Латиница, цифры, дефис. Потом не меняется: по нему зона вставлена на сайт.</p>')
			. '</td></tr>';
		echo '<tr><th>Включена</th><td><label><input type="checkbox" name="active" value="1"' . checked($z['active'], true, false) . '> показывать зону</label></td></tr>';
		echo '<tr><th>Ротация</th><td><label><input type="radio" name="mode" value="random"' . checked($z['mode'], 'random', false) . '> случайный баннер на каждом показе</label><br>'
			. '<label><input type="radio" name="mode" value="sequence"' . checked($z['mode'], 'sequence', false) . '> по очереди — каждый посетитель видит баннеры по кругу</label><br>'
			. '<label><input type="radio" name="mode" value="all"' . checked($z['mode'], 'all', false) . '> без ротации — все баннеры рядом</label></td></tr>';
		echo '<tr><th>Где показывать</th><td>'
			. '<label><input type="radio" name="where" value="all"' . checked($z['where'], 'all', false) . '> везде, где вставлена зона</label><br>'
			. '<label><input type="radio" name="where" value="front"' . checked($z['where'], 'front', false) . '> только на главной</label><br>'
			. '<label><input type="radio" name="where" value="posts"' . checked($z['where'], 'posts', false) . '> только в статьях (любых рубрик)</label><br>'
			. '<label><input type="radio" name="where" value="cats"' . checked($z['where'], 'cats', false) . '> только в рубриках:</label>'
			. '<div class="lb-cats"><ul class="lb-catlist">';
		wp_terms_checklist(0, ['taxonomy' => 'category', 'selected_cats' => array_map('intval', (array) $z['cats']), 'checked_ontop' => false, 'walker' => new Lean_Banners_Cat_Walker()]);
		echo '</ul><label><input type="checkbox" name="subcats" value="1"' . checked($z['subcats'], true, false) . '> вместе с подрубриками</label><br>'
			. '<label><input type="checkbox" name="on_archive" value="1"' . checked($z['on_archive'], true, false) . '> на странице рубрики</label><br>'
			. '<label><input type="checkbox" name="on_single" value="1"' . checked($z['on_single'], true, false) . '> в статьях рубрики</label></div></td></tr>';
		echo '<tr><th><label for="lb-mw">Ширина, не больше</label></th><td><input id="lb-mw" type="number" min="0" step="1" class="small-text" name="max_width" value="' . (int) $z['max_width'] . '"> px <span class="description">0 — по ширине колонки</span></td></tr>';
		echo '</tbody></table>';

		echo '<h2>Баннеры</h2><p class="description">Порядок меняется перетаскиванием (важен для ротации «по очереди»). Даты — включительно, пусто — без ограничения.</p>';
		echo '<div class="lb-rows">';
		foreach ($z['banners'] as $i => $b) self::row($i, $b);
		echo '</div><p><button type="button" class="button lb-add">+ Добавить баннер</button></p>';
		echo '<script type="text/html" id="tmpl-lb-row">';
		self::row('__i__', Lean_Banners_Store::normalize(['banners' => [[]]])['banners'][0]);
		echo '</script>';
		submit_button($slug ? 'Сохранить' : 'Создать зону');
		echo '</form></div>';
	}

	private static function row($i, array $b) {
		$n = 'banners[' . $i . ']';
		$src = $b['image'] && strpos($b['image'], '/') === 0 && strpos($b['image'], '//') !== 0 ? home_url($b['image']) : $b['image'];
		echo '<div class="lb-row">'
			. '<span class="lb-handle dashicons dashicons-menu" title="Перетащить"></span>'
			. '<div class="lb-preview">' . ($src ? '<img src="' . esc_url($src) . '" alt="">' : '') . '</div>'
			. '<div class="lb-fields">'
			. '<p><label>Картинка<br><input type="text" class="lb-image large-text" name="' . $n . '[image]" value="' . esc_attr($b['image']) . '" placeholder="адрес или /путь/от/корня.jpg"></label>'
			. '<input type="hidden" class="lb-id" name="' . $n . '[id]" value="' . (int) $b['id'] . '"> <button type="button" class="button lb-pick">Из медиатеки</button>'
			. ($b['w'] ? ' <span class="description">' . (int) $b['w'] . '×' . (int) $b['h'] . '</span>' : '') . '</p>'
			. '<p><label>Ссылка<br><input type="url" class="large-text" name="' . $n . '[link]" value="' . esc_attr($b['link']) . '" placeholder="https://… (пусто — без ссылки)"></label></p>'
			. '<p><label>Текст для незрячих (alt)<br><input type="text" class="large-text" name="' . $n . '[alt]" value="' . esc_attr($b['alt']) . '"></label></p>'
			. '<p class="lb-inline"><label><input type="checkbox" name="' . $n . '[active]" value="1"' . checked($b['active'], true, false) . '> показывать</label>'
			. '<label><input type="checkbox" name="' . $n . '[blank]" value="1"' . checked($b['blank'], true, false) . '> ссылка в новой вкладке</label>'
			. '<label>с <input type="date" name="' . $n . '[from]" value="' . esc_attr($b['from']) . '"></label>'
			. '<label>по <input type="date" name="' . $n . '[to]" value="' . esc_attr($b['to']) . '"></label></p>'
			. '</div><button type="button" class="button-link lb-remove" title="Убрать">Убрать</button></div>';
	}

	public static function save() {
		if (!current_user_can(self::cap())) wp_die('Нет прав.');
		check_admin_referer('lean_banners_save');
		$p = wp_unslash($_POST);
		$orig = sanitize_key($p['orig'] ?? '');
		$slug = $orig ?: sanitize_key($p['slug'] ?? '');
		$back = $orig ? ['zone' => $orig] : ['new' => 1];
		if (!$slug) { wp_safe_redirect(self::url($back + ['msg' => 'noslug'])); exit; }
		if (!$orig && Lean_Banners_Store::get($slug)) { wp_safe_redirect(self::url($back + ['msg' => 'exists'])); exit; }
		$banners = [];
		foreach ((array) ($p['banners'] ?? []) as $b) {
			$image = trim((string) ($b['image'] ?? ''));
			if ($image === '') continue;
			$image = strpos($image, '/') === 0 && strpos($image, '//') !== 0 ? '/' . ltrim(sanitize_text_field($image), '/') : esc_url_raw($image);
			$id = absint($b['id'] ?? 0);
			[$w, $h] = Lean_Banners_Store::image_size($image, $id);
			$date = fn($d) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $d) ? $d : '';
			$banners[] = [
				'image' => $image, 'id' => $id, 'w' => $w, 'h' => $h,
				'link' => esc_url_raw(trim((string) ($b['link'] ?? ''))),
				'alt' => sanitize_text_field($b['alt'] ?? ''),
				'blank' => !empty($b['blank']), 'active' => !empty($b['active']),
				'from' => $date($b['from'] ?? ''), 'to' => $date($b['to'] ?? ''),
			];
		}
		Lean_Banners_Store::save($slug, [
			'name' => sanitize_text_field($p['name'] ?? ''),
			'active' => !empty($p['active']),
			'mode' => in_array($p['mode'] ?? '', ['sequence', 'all'], true) ? $p['mode'] : 'random',
			'where' => in_array($p['where'] ?? '', ['all', 'front', 'posts', 'cats'], true) ? $p['where'] : 'all',
			'cats' => array_values(array_filter(array_map('absint', (array) ($p['lb_cats'] ?? [])))),
			'subcats' => !empty($p['subcats']),
			'on_archive' => !empty($p['on_archive']),
			'on_single' => !empty($p['on_single']),
			'max_width' => absint($p['max_width'] ?? 0),
			'banners' => $banners,
		]);
		wp_safe_redirect(self::url(['zone' => $slug, 'msg' => 'saved']));
		exit;
	}

	public static function delete() {
		$slug = sanitize_key($_GET['zone'] ?? '');
		if (!current_user_can(self::cap())) wp_die('Нет прав.');
		check_admin_referer('lean_banners_delete_' . $slug);
		Lean_Banners_Store::delete($slug);
		wp_safe_redirect(self::url(['msg' => 'deleted']));
		exit;
	}
}

/** Чекбоксы рубрик со своим именем поля (стандартное post_category тут не нужно). */
require_once ABSPATH . 'wp-admin/includes/template.php';
class Lean_Banners_Cat_Walker extends Walker_Category_Checklist {
	public function start_el(&$output, $category, $depth = 0, $args = [], $id = 0) {
		$checked = in_array((int) $category->term_id, (array) ($args['selected_cats'] ?? []), true);
		$output .= "\n<li><label><input type=\"checkbox\" name=\"lb_cats[]\" value=\"" . (int) $category->term_id . '"' . checked($checked, true, false) . '> '
			. esc_html($category->name) . '</label>';
	}
}
