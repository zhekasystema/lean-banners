<?php
/** Виджет «Зона баннеров» — для тем с классическими виджетами (в блочных — блок «Шорткод» или «Устаревший виджет»). */
defined('ABSPATH') || exit;

class Lean_Banners_Widget extends WP_Widget {

	public function __construct() {
		parent::__construct('lean_banners', 'Зона баннеров', ['description' => 'Баннеры из Lean Banners с ротацией']);
	}

	public function widget($args, $instance) {
		$h = Lean_Banners_Front::render($instance['zone'] ?? '');
		if ($h === '') return;
		echo $args['before_widget'] . $h . $args['after_widget'];
	}

	public function form($instance) {
		$cur = $instance['zone'] ?? '';
		$id = $this->get_field_id('zone');
		echo '<p><label for="' . esc_attr($id) . '">Зона:</label> <select class="widefat" id="' . esc_attr($id) . '" name="' . esc_attr($this->get_field_name('zone')) . '">';
		foreach (Lean_Banners_Store::zones() as $slug => $z) {
			echo '<option value="' . esc_attr($slug) . '"' . selected($cur, $slug, false) . '>' . esc_html(($z['name'] ?? '') ?: $slug) . '</option>';
		}
		echo '</select></p>';
	}

	public function update($new, $old) {
		return ['zone' => sanitize_key($new['zone'] ?? '')];
	}
}
