<div align="center">

# Lean Banners

**Зоны баннеров с ротацией, которая работает и при кэше страниц. Грузится только показанная картинка.**<br>
**Banner zones with rotation that works with full-page caching. Only the displayed image is loaded.**

![WordPress 6.0+](https://img.shields.io/badge/WordPress-6.0%2B-21759b?logo=wordpress)
![PHP 7.4+](https://img.shields.io/badge/PHP-7.4%2B-777bb4?logo=php)
![No dependencies](https://img.shields.io/badge/dependencies-none-green)
![License: GPL-2.0-or-later](https://img.shields.io/badge/license-GPL--2.0--or--later-lightgrey)

[Русский](#русский) · [English](#english)

</div>

---

## Русский

В зоне несколько баннеров, на каждом показе виден один: случайный или по очереди (у каждого посетителя по кругу, счётчик в `localStorage`). Либо без ротации, все рядом: например, ряд логотипов партнёров. Выбор делает браузер встроенным скриптом, поэтому ротация работает при кэше страниц (nginx, плагины кэша). Место под картинку резервируется заранее (`width`/`height` и `aspect-ratio`), страница не прыгает.

### Админка

Меню **Баннеры**: список зон → редактор зоны.

- Название, код (не меняется после создания), вкл/выкл.
- Ротация: случайно, по очереди или все рядом.
- Где показывать: везде, только на главной, только в статьях или в выбранных рубриках (с подрубриками; на странице рубрики и/или в статьях).
- Максимальная ширина.
- Баннеры: картинка (из медиатеки или по адресу, можно `/путь/от/корня.jpg`), ссылка, alt, новая вкладка, показ, даты с/по. Порядок меняется перетаскиванием. Размер картинки определяется при сохранении.

Права: `edit_theme_options`, меняются фильтром `lean_banners_capability`.

### Вывод

- Шорткод `[lean_banners zone="код"]` (в блочных виджетах — через блок «Шорткод»).
- Виджет «Зона баннеров» (классические виджеты).
- В теме: `<?php echo lean_banners('код'); ?>`.

Без JS показывается первый баннер (`<noscript>`). Если подходящий баннер один, выводится обычная разметка без скрипта.

### Хуки

- `lean_banners_saved` (action, `$zones`) — после сохранения или удаления зоны. Сюда удобно повесить сброс кэша страниц.
- `lean_banners_capability` (filter).

Данные хранятся в опции `lean_banners` и удаляются вместе с плагином.

### Установка

1. Скачайте zip из [Releases](https://github.com/zhekasystema/lean-banners/releases) и установите через «Плагины → Добавить новый → Загрузить», или скопируйте папку `lean-banners` в `wp-content/plugins/`.
2. Активируйте плагин, создайте зону в меню «Баннеры» и выведите её шорткодом или виджетом.

### Лицензия

[GPL-2.0-or-later](LICENSE) © 2026 Evgeny Fed

---

## English

A zone holds several banners; each page view shows one, either random or in sequence (per visitor, counter in `localStorage`), or all of them side by side (e.g. a partner logo row). The choice is made in the browser by a tiny inline script, so rotation keeps working behind full-page caches, and only the displayed image is downloaded. Image space is reserved to avoid layout shift.

### Features

- Display rules: everywhere, front page only, single posts only, or selected categories (with subcategories).
- Per-banner image (media library or URL), link, alt, new tab, on/off, start/end dates; drag-and-drop ordering.
- Output: shortcode `[lean_banners zone="code"]`, a classic widget, or `lean_banners('code')` in a theme.
- Hooks: `lean_banners_saved` (purge your page cache here), `lean_banners_capability`.
- No-JS fallback shows the first banner. Data lives in the `lean_banners` option and is removed on uninstall.

The admin interface is in Russian.

### Installation

Download the zip from [Releases](https://github.com/zhekasystema/lean-banners/releases) and upload it in Plugins → Add New, or copy the `lean-banners` folder to `wp-content/plugins/`, then activate.

### License

[GPL-2.0-or-later](LICENSE) © 2026 Evgeny Fed
