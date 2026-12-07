<?php
/**
 * Вывод зоны. Условия показа проверяет сервер, а какой баннер показать, выбирает браузер (встроенный скрипт):
 * страница может лежать в кэше, а ротация всё равно работает. Грузится только выбранная картинка.
 */
defined('ABSPATH') || exit;

class Lean_Banners_Front {

	public static function init() {
		add_shortcode('lean_banners', fn($a) => self::render(shortcode_atts(['zone' => ''], $a)['zone']));
		add_action('wp_head', [__CLASS__, 'css']);
	}

	public static function css() {
		echo "<style id=\"lean-banners-css\">.lean-banners{margin:0 auto 1.5em}.lean-banners img{display:block;width:100%;height:auto}.lean-banners__list{display:flex;flex-wrap:wrap;justify-content:center;align-items:center;gap:1.5em 3em;margin:0;padding:0;list-style:none}.lean-banners__list img{width:auto;max-width:100%}</style>\n";
	}

	public static function render($slug) {
		$slug = sanitize_key($slug);
		$z = Lean_Banners_Store::get($slug);
		if (!$z || !$z['active'] || !self::visible($z)) return '';
		$today = current_time('Y-m-d');
		$list = [];
		foreach ($z['banners'] as $b) {
			if (!$b['active'] || !$b['image']) continue;
			if ($b['from'] && $today < $b['from']) continue;
			if ($b['to'] && $today > $b['to']) continue;
			$src = strpos($b['image'], '/') === 0 && strpos($b['image'], '//') !== 0 ? home_url($b['image']) : $b['image'];
			$list[] = [esc_url($src), (int) $b['w'], (int) $b['h'], $b['link'] ? esc_url($b['link']) : '', $b['alt'], $b['blank'] ? 1 : 0];
		}
		if (!$list) return '';
		$style = $z['max_width'] ? 'max-width:' . (int) $z['max_width'] . 'px' : '';
		$cls = 'lean-banners lean-banners--' . $slug;
		if ($z['mode'] === 'all') {
			// все баннеры рядом, в порядке из админки
			$li = array_map(fn($x) => '<li>' . self::static_html($x, true) . '</li>', $list);
			return '<div class="' . esc_attr($cls) . ' lean-banners--all" style="' . $style . '"><ul class="lean-banners__list">' . implode('', $li) . '</ul></div>';
		}
		if (count($list) === 1) {
			return '<div class="' . esc_attr($cls) . '" style="' . $style . '">' . self::static_html($list[0]) . '</div>';
		}
		// sequence — у каждого посетителя по очереди (счётчик в localStorage), random — случайный на каждом показе
		$seq = $z['mode'] === 'sequence' ? 1 : 0;
		return '<div class="' . esc_attr($cls) . '" style="' . $style . '" data-z="' . esc_attr($slug) . '" data-s="' . $seq . '" data-b="' . esc_attr(wp_json_encode($list)) . '"></div>'
			. '<script>(function(e){var b=JSON.parse(e.dataset.b),n=Math.floor(Math.random()*b.length);'
			. 'if(e.dataset.s==="1"){try{var k="lean_banners_"+e.dataset.z,v=parseInt(localStorage.getItem(k),10);n=isNaN(v)?n:(v+1)%b.length;localStorage.setItem(k,n)}catch(_){}}'
			. 'var x=b[n],i=new Image(),p=e;i.src=x[0];i.alt=x[4];i.decoding="async";'
			. 'if(x[1]&&x[2]){i.width=x[1];i.height=x[2];e.style.aspectRatio=x[1]+"/"+x[2]}'
			. 'if(x[3]){p=document.createElement("a");p.href=x[3];if(x[5]){p.target="_blank";p.rel="noopener"}e.appendChild(p)}'
			. 'p.appendChild(i)})(document.currentScript.previousElementSibling)</script>'
			. '<noscript><div class="' . esc_attr($cls) . '" style="' . $style . '">' . self::static_html($list[0]) . '</div></noscript>';
	}

	private static function static_html($x, $lazy = false) {
		$img = '<img src="' . $x[0] . '" alt="' . esc_attr($x[4]) . '"' . ($x[1] && $x[2] ? ' width="' . $x[1] . '" height="' . $x[2] . '"' : '')
			. ($lazy ? ' loading="lazy"' : '') . ' decoding="async">';
		if (!$x[3]) return $img;
		return '<a href="' . $x[3] . '"' . ($x[5] ? ' target="_blank" rel="noopener"' : '') . '>' . $img . '</a>';
	}

	private static function visible(array $z) {
		if ($z['where'] === 'all') return true;
		if ($z['where'] === 'front') return is_front_page();
		if ($z['where'] === 'posts') return is_singular('post');
		$cats = array_map('intval', (array) $z['cats']);
		if (!$cats) return false;
		$in = function ($id) use ($cats, $z) {
			foreach ($cats as $c) {
				if ($id === $c || ($z['subcats'] && cat_is_ancestor_of($c, $id))) return true;
			}
			return false;
		};
		if (is_category()) return $z['on_archive'] && $in(get_queried_object_id());
		if (is_singular('post')) return $z['on_single'] && (bool) array_filter(wp_get_post_categories(get_queried_object_id()), $in);
		return false;
	}
}
