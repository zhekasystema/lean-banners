<?php
/**
 * Хранение зон: одна опция lean_banners = ['zones' => [slug => zone]].
 * zone: name, active, mode (random|sequence|all), where (all|front|posts|cats), cats[], subcats, on_archive, on_single,
 *       max_width, banners[] = [image, id, w, h, link, alt, blank, active, from, to].
 */
defined('ABSPATH') || exit;

class Lean_Banners_Store {

	public static function zones() {
		$o = get_option(LEAN_BANNERS_OPTION);
		return is_array($o) && is_array($o['zones'] ?? null) ? $o['zones'] : [];
	}

	public static function get($slug) {
		$z = self::zones()[$slug] ?? null;
		return $z ? self::normalize($z) : null;
	}

	public static function defaults() {
		return [
			'name' => '', 'active' => true, 'mode' => 'random', 'where' => 'all',
			'cats' => [], 'subcats' => true, 'on_archive' => true, 'on_single' => true,
			'max_width' => 0, 'banners' => [],
		];
	}

	public static function normalize(array $z) {
		$z = array_merge(self::defaults(), $z);
		$z['banners'] = array_values(array_map(fn($b) => array_merge([
			'image' => '', 'id' => 0, 'w' => 0, 'h' => 0, 'link' => '', 'alt' => '',
			'blank' => true, 'active' => true, 'from' => '', 'to' => '',
		], (array) $b), (array) $z['banners']));
		return $z;
	}

	public static function save($slug, array $zone) {
		$zones = self::zones();
		$zones[$slug] = $zone;
		self::write($zones);
	}

	public static function delete($slug) {
		$zones = self::zones();
		unset($zones[$slug]);
		self::write($zones);
	}

	private static function write(array $zones) {
		ksort($zones);
		update_option(LEAN_BANNERS_OPTION, ['zones' => $zones], true);
		// для сброса кэша страниц сайта: add_action('lean_banners_saved', 'my_cache_purge')
		do_action('lean_banners_saved', $zones);
	}

	/** Размер картинки: из медиатеки, иначе из файла, если он лежит на этом сайте. */
	public static function image_size($url, $id) {
		if ($id && ($src = wp_get_attachment_image_src($id, 'full'))) return [(int) $src[1], (int) $src[2]];
		$path = wp_parse_url($url, PHP_URL_PATH);
		$host = wp_parse_url($url, PHP_URL_HOST);
		if (!$path || ($host && $host !== wp_parse_url(home_url(), PHP_URL_HOST))) return [0, 0];
		$home_path = rtrim((string) wp_parse_url(home_url(), PHP_URL_PATH), '/');
		if ($home_path && strpos($path, $home_path . '/') === 0) $path = substr($path, strlen($home_path));
		$file = ABSPATH . ltrim(rawurldecode($path), '/');
		$real = realpath($file);
		if (!$real || strpos($real, realpath(ABSPATH)) !== 0) return [0, 0];
		$s = @getimagesize($real);
		return $s ? [(int) $s[0], (int) $s[1]] : [0, 0];
	}
}
