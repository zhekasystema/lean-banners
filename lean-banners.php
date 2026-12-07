<?php
/**
 * Plugin Name: Lean Banners
 * Description: Зоны баннеров: в зоне несколько баннеров, на каждом показе — один (случайный или по очереди) или все рядом. Выбор делает браузер, поэтому ротация работает и при кэше страниц; грузится только показанная картинка. Условия показа — везде, на главной, в статьях или в выбранных рубриках. Вывод — шорткод [lean_banners zone="…"] или виджет.
 * Version: 1.1.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: Evgeny Fed
 * Author URI: https://github.com/zhekasystema
 * Plugin URI: https://github.com/zhekasystema/lean-banners
 * License: GPL-2.0-or-later
 * Text Domain: lean-banners
 * Update URI: false
 */
defined('ABSPATH') || exit;

define('LEAN_BANNERS_VERSION', '1.1.0');
define('LEAN_BANNERS_FILE', __FILE__);
define('LEAN_BANNERS_OPTION', 'lean_banners');

require_once __DIR__ . '/includes/class-store.php';
require_once __DIR__ . '/includes/class-front.php';
require_once __DIR__ . '/includes/class-widget.php';

Lean_Banners_Front::init();
add_action('widgets_init', fn() => register_widget('Lean_Banners_Widget'));

if (is_admin()) {
	require_once __DIR__ . '/includes/class-admin.php';
	Lean_Banners_Admin::init();
}

/** Вывод зоны из шаблона темы: echo lean_banners('zone'); */
function lean_banners($zone) {
	return Lean_Banners_Front::render($zone);
}
