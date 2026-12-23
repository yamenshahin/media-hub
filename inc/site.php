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
		foreach (['followers', 'followers_number', 'monthly_views', 'platforms_count', 'licence_number', 'founded_year', 'years', 'turnaround', 'languages_count', 'bundle_min', 'bundle_rate', 'currency'] as $name) {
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

/** A link field (array with url / title / target) as href + target attributes. */
function mh_link_attrs($link): string
{
	if (!is_array($link) || empty($link['url'])) {
		return 'href="#"';
	}
	$attrs = 'href="' . esc_url($link['url']) . '"';
	if (!empty($link['target'])) {
		$attrs .= ' target="' . esc_attr($link['target']) . '" rel="noopener"';
	}

	return $attrs;
}

/** Top-level items of the menu assigned to a location: [['url' => , 'title' => , 'target' => ], …]. */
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

	$links = [];
	foreach ($items as $item) {
		if ((int) $item->menu_item_parent === 0) {
			$links[] = ['url' => $item->url, 'title' => $item->title, 'target' => $item->target];
		}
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
