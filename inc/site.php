<?php
/**
 * Site facts and small display helpers.
 *
 * Site facts live on one options page (Site facts). They are entered once and read by the header, the footer,
 * the cart and any band. Band text can name a fact as {name}, e.g. {licence_number}, and gets its value at render.
 */

if (!defined('ABSPATH')) {
	exit;
}

/** One value from the Site facts options page. */
function mh_site(string $name, $default = '')
{
	static $cache = [];
	if (!array_key_exists($name, $cache)) {
		$cache[$name] = function_exists('get_field') ? get_field($name, 'option') : null;
	}
	$value = $cache[$name];

	return ($value === null || $value === '' || $value === false || $value === []) ? $default : $value;
}

/** The facts band text may name as {placeholders}. */
function mh_facts(): array
{
	static $facts = null;
	if ($facts === null) {
		$facts = [];
		foreach (['followers', 'followers_number', 'monthly_views', 'platforms_count', 'licence_number', 'founded_year', 'years', 'turnaround', 'languages_count', 'bundle_min', 'bundle_rate', 'currency', 'phone', 'email'] as $name) {
			$facts['{' . $name . '}'] = (string) mh_site($name);
		}
		$facts['{site_name}'] = get_bloginfo('name');
		$facts['{year}'] = wp_date('Y');
	}

	return $facts;
}

/** Band text with its {placeholders} filled in. Not escaped: escape on output. */
function mh_text($text): string
{
	$text = (string) $text;

	return strpos($text, '{') === false ? $text : strtr($text, mh_facts());
}

/**
 * Band text that may carry a few inline marks: links, and spans that set a direction (a phone number or an email
 * address inside an Arabic sentence). {placeholders} are filled in. Safe to print as it is.
 */
function mh_rich($text): string
{
	static $allowed = [
		'a' => ['href' => true, 'dir' => true, 'class' => true, 'target' => true, 'rel' => true],
		'span' => ['dir' => true, 'class' => true],
		'bdi' => ['dir' => true],
		'strong' => [],
		'em' => [],
		'br' => [],
	];

	return wp_kses(mh_text($text), $allowed);
}

/** A textarea as its paragraphs: one per line, empty lines dropped. Not escaped. */
function mh_paragraphs($text): array
{
	return array_values(array_filter(array_map('trim', preg_split('/\R+/u', (string) $text))));
}

/**
 * A heading with a hand-drawn stroke under one word: "one *word* here" → the word between asterisks carries the
 * stroke, drawn the first time its [data-mh-inview="once"] host is seen. $light: on a dark band. Safe to print.
 */
function mh_stroke($text, bool $light = false): string
{
	$stroke = '<svg viewBox="0 0 100 18" preserveAspectRatio="none" aria-hidden="true"><path pathLength="1" d="M98 7C70 1 32 2 3 8"/><path pathLength="1" d="M82 14C64 10 42 10 22 13"/></svg>';
	$class = $light ? 'mh-swoosh mh-swoosh--light' : 'mh-swoosh';

	return preg_replace('/\*([^*]+)\*/u', '<span class="' . $class . '">$1' . $stroke . '</span>', esc_html(mh_text($text)), 1);
}

/** An amount as the cart script prints it: Western digits, comma between thousands. */
function mh_amount($amount): string
{
	return number_format((float) $amount);
}

/** An amount with the site's currency label, e.g. "1,500 SAR". */
function mh_price($amount): string
{
	/* translators: 1: amount, 2: currency label */
	return sprintf(_x('%1$s %2$s', 'price', 'media-hub'), mh_amount($amount), mh_site('currency'));
}

/** The arrow that points forward in the reading direction. */
function mh_arrow(): string
{
	return is_rtl() ? '←' : '→';
}

/** The arrow that points out and away: up and forward in the reading direction. */
function mh_arrow_out(): string
{
	return is_rtl() ? '↖' : '↗';
}

/**
 * An address that is only a #fragment, made to work on every page: it stays as it is when this page has the band
 * it names (or a part inside that band), and otherwise leads to the same fragment on the home page.
 */
function mh_local_url($url): string
{
	$url = (string) $url;
	if (strlen($url) < 2 || $url[0] !== '#') {
		return $url;
	}
	$id = substr($url, 1);
	foreach (mh_page_bands() as $band) {
		if ($id === $band['id'] || strpos($id, $band['id'] . '-') === 0) {
			return $url;
		}
	}

	return home_url('/') . $url;
}

/** A link field (array with url / title / target) as href + target attributes. */
function mh_link_attrs($link): string
{
	if (!is_array($link) || empty($link['url'])) {
		return 'href="#"';
	}
	$attrs = 'href="' . esc_url(mh_local_url($link['url'])) . '"';
	if (!empty($link['target'])) {
		$attrs .= ' target="' . esc_attr($link['target']) . '" rel="noopener"';
	}

	return $attrs;
}

/** The breadcrumb of an inner page: the home page, then this page. */
function mh_breadcrumb(string $class = ''): void
{
	?>
	<nav class="mh-enter flex items-center gap-2.5 font-label-lg text-label-lg text-on-surface-variant <?php echo esc_attr($class); ?>" aria-label="<?php esc_attr_e('Breadcrumb', 'media-hub'); ?>">
		<a class="transition-colors hover:text-primary-container" href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('Home', 'media-hub'); ?></a>
		<span aria-hidden="true"><?php echo esc_html(mh_arrow()); ?></span>
		<span class="text-ink" aria-current="page"><?php echo esc_html(get_the_title(get_queried_object_id())); ?></span>
	</nav>
	<?php
}

/**
 * The header a page wears: [] for the site header (the menu of pages), or a closed header of the page's own, as
 * ['menu' => [[title, url]…], 'button' => link, 'footer_menu' => […]]: a landing page keeps the visitor on it, so its
 * menu lists its own bands and its button goes to its own packages.
 */
function mh_closed_header(): array
{
	static $header = null;
	if ($header === null) {
		$header = [];
		$fields = is_page() && function_exists('get_field') ? get_field('header', get_queried_object_id()) : null;
		if (is_array($fields) && ($fields['kind'] ?? '') === 'closed') {
			$links = static function ($rows): array {
				$out = [];
				foreach (is_array($rows) ? $rows : [] as $row) {
					if (is_array($row) && !empty($row['title']) && !empty($row['url'])) {
						$out[] = ['url' => mh_local_url($row['url']), 'title' => mh_text($row['title']), 'target' => '', 'current' => ''];
					}
				}

				return $out;
			};
			$menu = $links($fields['menu'] ?? []);
			$header = ['menu' => $menu, 'button' => $fields['button'] ?? null, 'footer_menu' => $links($fields['footer_menu'] ?? []) ?: $menu];
		}
	}

	return $header;
}

/**
 * The site header's button (Site facts). On the page it points to, it goes down that page instead: to the shelves
 * band when the page has one, else to the band under the first.
 */
function mh_header_button()
{
	$button = mh_site('header_button');
	if (!is_array($button) || empty($button['url']) || !is_singular()) {
		return $button;
	}
	// Compared by path, so the button's address may be written with or without the site's own address.
	$path = static fn($url): string => untrailingslashit((string) wp_parse_url((string) $url, PHP_URL_PATH));
	$here = $path(get_permalink(get_queried_object_id()));
	if ($here !== '' && $path(strtok($button['url'], '#')) === $here) {
		$bands = mh_page_bands();
		$target = mh_band_id('shelves') ?: ($bands[1]['id'] ?? '');
		if ($target !== '') {
			$button['url'] = '#' . $target;
		}
	}

	return $button;
}

/**
 * Top-level items of the menu assigned to a location: [['url' => , 'title' => , 'target' => , 'current' => ], …].
 * current: 'page' for the page being shown, 'true' for the page a service page belongs under (the services page),
 * '' otherwise. A link into a band of this page is marked by the script as that band is read.
 */
function mh_menu_items(string $location): array
{
	$locations = get_nav_menu_locations();
	if (empty($locations[$location])) {
		return [];
	}
	$items = wp_get_nav_menu_items($locations[$location]);
	if (!is_array($items)) {
		return [];
	}

	$here = is_singular() ? (int) get_queried_object_id() : 0;
	$services_page = is_singular('mh_service') ? (int) mh_site('services_page', 0) : 0;
	$links = [];
	foreach ($items as $item) {
		if ((int) $item->menu_item_parent !== 0) {
			continue;
		}
		$current = '';
		if ($item->type === 'post_type' && strpos((string) $item->url, '#') === false) {
			$object = (int) $item->object_id;
			$current = $object === $here ? 'page' : ($services_page && $object === $services_page ? 'true' : '');
		}
		$links[] = ['url' => $item->url, 'title' => $item->title, 'target' => $item->target, 'current' => $current];
	}

	return $links;
}

/** The flat bird: the small mark on main buttons (it wakes when its .mh-spark parent is hovered). */
function mh_bird(string $class = 'mh-bird h-3 w-auto shrink-0 text-secondary-fixed'): string
{
	return '<svg class="' . esc_attr($class) . '" viewBox="0 0 40 18" fill="currentColor" aria-hidden="true"><use href="#mh-bird"/></svg>';
}

/** The eight-bird ring of the logo. */
function mh_ring(string $class): string
{
	$birds = '';
	foreach ([['#057338', [0, 90, 180, 270]], ['#B38A38', [45, 135, 225, 315]]] as [$fill, $turns]) {
		$birds .= '<g fill="' . $fill . '">';
		foreach ($turns as $turn) {
			$birds .= '<use href="#mh-ring-bird"' . ($turn ? ' transform="rotate(' . $turn . ' 32 32)"' : '') . '/>';
		}
		$birds .= '</g>';
	}

	return '<svg class="' . esc_attr($class) . '" viewBox="0 0 64 64" aria-hidden="true">' . $birds . '</svg>';
}

/**
 * The logo link: ring + the wordmark picture set under Site facts (the site name when there is none).
 * The ring sits on the left in both directions, as in the logo.
 */
function mh_logo(array $args = []): void
{
	$args += ['class' => '', 'ring' => 'size-16', 'wordmark' => 'h-11', 'lazy' => false];
	$name = get_bloginfo('name');
	$wordmark = (int) mh_site('logo_wordmark', 0);
	$src = $wordmark ? wp_get_attachment_image_src($wordmark, 'full') : false;
	?>
	<a class="mh-logo flex items-center rtl:flex-row-reverse <?php echo esc_attr($args['class']); ?>" href="<?php echo esc_url(home_url('/')); ?>" rel="home"
		aria-label="<?php echo esc_attr($name); ?>">
		<?php echo mh_ring('mh-ring shrink-0 ' . $args['ring']); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<?php if ($src): ?>
			<img class="w-auto shrink-0 translate-y-0.5 <?php echo esc_attr($args['wordmark']); ?>" src="<?php echo esc_url($src[0]); ?>"
				alt="<?php echo esc_attr($name); ?>" width="<?php echo (int) $src[1]; ?>" height="<?php echo (int) $src[2]; ?>"
				<?php echo $args['lazy'] ? 'loading="lazy" ' : ''; ?>decoding="async">
		<?php else: ?>
			<span class="font-headline-sm text-headline-sm text-ink"><?php echo esc_html($name); ?></span>
		<?php endif; ?>
	</a>
	<?php
}
