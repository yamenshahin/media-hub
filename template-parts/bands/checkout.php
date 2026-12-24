<?php
/**
 * Band: checkout — the shop's checkout, for the page the shop plugin uses as its checkout page.
 *
 * Checkout view: the page's path, its title and the three stages of an order; then the form in three numbered parts
 * (details, payment method, notes) beside the order itself on deep forest, which stays pinned and follows the cart.
 * The order is changed in the header's cart sheet ("edit"). An empty cart shows one line and the way back to the
 * services. The form is the theme's own: the script checks it and posts it to the shop's checkout, which validates
 * it again, creates the order and hands it to the payment method (assets/js/site.js, "Band: checkout"). The payment
 * rows are the shop's available methods, each with its own name, note and logo; a method that only works with Apple
 * Pay stays hidden until the script finds the device has it. A method may send the buyer away to pay: the script
 * goes where the method points. When the buyer comes back with a payment that failed, the line beside the button
 * says why (the shop's queued notices, and the reason such a method puts in the address), and the page opens on it.
 *
 * Pay-for-order view (the same page, at the shop's order-pay address, for an order that already exists: one made by
 * hand, or one whose payment failed): that order's lines and total, the payment rows and a pay button. Its form is
 * the shop's own pay form in the band's markup, sent the plain way, so the shop pays it as it pays any order.
 *
 * Order-received view (the same page, at the address a placed order lands on): the three stages all done, the
 * headline and the order's number on deep forest; what happens now, as numbered steps; then the order's lines and
 * totals beside the buyer's details. The order is shown only to an address that carries the order's own key.
 *
 * Without the shop plugin the band prints nothing.
 *
 * $args: see inc/bands.php. Fields: empty_heading, empty_text, empty_button, summary_note, notes_placeholder, note,
 * received_title, received_ref_label, received_text, next_heading, next_steps[] (title, text), received_button,
 * received_link.
 */

if (!defined('ABSPATH')) {
	exit;
}

if (!mh_shop_ready()) {
	return;
}

$band = $args['band'];
$id = $args['id'];
$title_id = $id . '-title';
$currency = mh_site('currency');
$t = static fn(string $key): string => mh_text($band[$key] ?? '');
$bird = mh_bird();
$services_url = mh_services_url();
$services_title = get_the_title((int) mh_site('services_page', 0));
$page_title = get_the_title(get_queried_object_id());
$steps = [__('Your order', 'media-hub'), __('Details and payment', 'media-hub'), __('Confirmation', 'media-hub')];
$discount_label = mh_shop_discount_label();
$line = static function (array $row) use ($currency): string {
	return '<li class="mh-summary__line">'
		. '<span class="mh-summary__name">' . esc_html($row['name']) . '</span>'
		. '<span class="mh-summary__sum">' . esc_html(mh_amount($row['total'])) . ' ' . esc_html($currency) . '</span>'
		. '<span class="mh-summary__qty">' . esc_html(mh_amount($row['unit'])) . ' ' . esc_html($currency) . ' × ' . (int) $row['qty'] . '</span>'
		. '</li>';
};
$label = 'font-label-lg text-label-lg text-ink';
$field = 'bg-sand px-4 py-3 font-body-md text-body-md text-ink placeholder:text-outline aria-[invalid=true]:bg-error-container';
$error = 'hidden font-label-md text-label-md text-error peer-aria-[invalid=true]:block';
$link = 'underline decoration-brass decoration-2 underline-offset-4 transition-colors duration-200 hover:text-primary-container';
$doc = static fn(int $page): string => $page ? '<a class="' . esc_attr($link) . '" href="' . esc_url((string) get_permalink($page)) . '">' . esc_html(get_the_title($page)) . '</a>' : '';

// The payment rows. A wallet row waits, hidden, for the script; the first other row is the one chosen.
$payment_rows = static function (array $rows): void {
	$chosen = '';
	foreach ($rows as $row) {
		if (!$row['wallet']) {
			$chosen = $row['id'];
			break;
		}
	}
	foreach ($rows as $row) {
		?>
		<label class="mh-pay" data-method="<?php echo esc_attr($row['id']); ?>"<?php echo $row['wallet'] ? ' data-wallet="apple-pay" hidden' : ''; ?>>
			<input class="sr-only" type="radio" name="payment_method" value="<?php echo esc_attr($row['id']); ?>"<?php checked($row['id'], $chosen); ?>>
			<span class="mh-pay__mark" aria-hidden="true"></span>
			<span>
				<span class="mh-pay__name"><?php echo esc_html($row['name']); ?></span>
				<?php if ($row['note'] !== ''): ?>
					<span class="mh-pay__note"><?php echo esc_html($row['note']); ?></span>
				<?php endif; ?>
			</span>
			<?php if ($row['logo'] !== ''): ?>
				<img class="mh-pay__logo" src="<?php echo esc_url($row['logo']); ?>" alt="" decoding="async">
			<?php endif; ?>
		</label>
		<?php
	}
};

// The terms box, with its links to the two documents.
$terms_box = static function (string $error_id) use ($doc, $error): void {
	?>
	<label class="mh-agree">
		<input class="peer sr-only" type="checkbox" name="terms" value="1" required aria-describedby="<?php echo esc_attr($error_id); ?>">
		<span class="mh-agree__mark" aria-hidden="true"></span>
		<?php /* translators: 1: link to the terms, 2: link to the privacy policy */ ?>
		<span class="font-body-md text-body-md text-ink"><?php echo wp_kses(sprintf(__('I agree to the %1$s and the %2$s', 'media-hub'), $doc((int) wc_terms_and_conditions_page_id()), $doc((int) wc_privacy_policy_page_id())), ['a' => ['class' => true, 'href' => true]]); ?></span>
		<span class="mh-agree__error <?php echo esc_attr($error); ?>" id="<?php echo esc_attr($error_id); ?>"><?php esc_html_e('Agree to the terms to place the order.', 'media-hub'); ?></span>
	</label>
	<?php
};

// What the page has to say when it opens (a failed payment, the shop's notices), for the line beside the button.
$messages = mh_shop_is_received() ? [] : mh_shop_checkout_messages();
$status_text = implode(' ', array_column($messages, 'text'));
$status_error = (bool) array_filter(array_column($messages, 'error'));
$status = static function (string $idle) use ($status_text, $status_error): void {
	?>
	<p class="font-label-md text-label-md text-on-surface-variant data-[state=error]:text-error" data-form-status role="status" data-idle="<?php echo esc_attr($idle); ?>"<?php echo $status_error ? ' data-state="error"' : ''; ?>><?php echo esc_html($status_text !== '' ? $status_text : $idle); ?></p>
	<?php
};

$stages = static function (int $current, string $class) use ($steps): void {
	?>
	<ol class="<?php echo esc_attr($class); ?>" aria-label="<?php esc_attr_e('Stages of the order', 'media-hub'); ?>">
		<?php foreach ($steps as $i => $step): ?>
			<li<?php echo $i < $current ? ' data-done' : ($i === $current ? ' aria-current="step"' : ''); ?>><span aria-hidden="true"><?php echo esc_html(sprintf('%02d', $i + 1)); ?></span><?php echo esc_html($step); ?></li>
		<?php endforeach; ?>
	</ol>
	<?php
};

// ---- The order-received view -------------------------------------------------------------------------------
if (mh_shop_is_received()):
	$order = mh_shop_received_order();
	$next = array_values(array_filter((array) ($band['next_steps'] ?? []), static fn($row) => is_array($row) && !empty($row['title'])));
	$details = !$order ? [] : array_filter([
		[__('Name', 'media-hub'), $order['name'], ''],
		[__('Organisation or company', 'media-hub'), $order['company'], ''],
		[__('Mobile', 'media-hub'), $order['mobile'], ' class="tabular-nums" dir="ltr"'],
		[__('Email', 'media-hub'), $order['email'], ' dir="ltr"'],
		[__('Payment method', 'media-hub'), $order['payment'], ''],
		[__('Notes', 'media-hub'), $order['notes'], ' class="whitespace-pre-line"'],
	], static fn($row) => $row[1] !== '');
	?>
	<section class="relative w-full overflow-hidden bg-forest pt-10 pb-14 text-on-tertiary lg:pt-16 lg:pb-24" id="<?php echo esc_attr($id); ?>" data-band="checkout" data-view="received" aria-labelledby="<?php echo esc_attr($title_id); ?>">
		<div class="relative max-w-[1360px] mx-auto px-4 md:px-8">
			<svg class="mh-flit pointer-events-none absolute end-6 top-2 w-8 text-secondary-container/60 md:end-16 md:w-10" style="--r:-12deg" viewBox="0 0 40 18" fill="currentColor" aria-hidden="true"><use href="#mh-bird"/></svg>
			<svg class="mh-flit pointer-events-none absolute end-24 bottom-0 hidden w-7 text-on-tertiary/35 md:block" style="--r:12deg;--d:-3.5s" viewBox="0 0 40 18" fill="currentColor" aria-hidden="true"><use href="#mh-bird"/></svg>
			<?php $stages(2, 'mh-steps mh-steps--light mh-enter'); ?>
			<h1 id="<?php echo esc_attr($title_id); ?>" class="mh-checkout__title mh-enter mt-8 font-display-lg text-[2.75rem] font-bold tracking-[-0.02em] [--i:1] sm:text-[3.75rem] lg:mt-10 lg:text-[5rem]"><?php echo esc_html($t('received_title')); ?></h1>
			<p class="mh-enter mt-5 max-w-2xl font-body-lg text-body-lg opacity-85 [--i:2]"><?php if ($order): ?><?php echo esc_html($t('received_ref_label')); ?> <span class="font-label-lg text-label-lg text-secondary-container tabular-nums" dir="ltr"><?php echo esc_html($order['ref']); ?></span>. <?php endif; ?><?php echo esc_html($t('received_text')); ?></p>
		</div>
	</section>

	<?php if ($next): ?>
		<section class="w-full bg-canvas py-14 lg:py-24" id="<?php echo esc_attr($id); ?>-next" aria-labelledby="<?php echo esc_attr($id); ?>-next-title">
			<div class="max-w-[1360px] mx-auto grid grid-cols-1 gap-10 px-4 md:px-8 lg:grid-cols-12 lg:gap-8">
				<div class="lg:col-span-4">
					<h2 id="<?php echo esc_attr($id); ?>-next-title" class="mh-checkout__title font-headline-lg text-headline-lg-mobile text-ink md:text-headline-lg lg:text-display-lg"><?php echo esc_html($t('next_heading')); ?></h2>
				</div>
				<ol class="grid gap-10 lg:col-span-8 lg:gap-12">
					<?php foreach ($next as $i => $row): ?>
						<li class="grid grid-cols-[2.75rem_minmax(0,1fr)] gap-x-4 lg:grid-cols-[3.25rem_minmax(0,1fr)] lg:gap-x-6">
							<span class="pt-1.5 font-display-lg text-[1.125rem] font-bold text-brass tabular-nums lg:pt-2.5" aria-hidden="true"><?php echo esc_html(sprintf('%02d', $i + 1)); ?></span>
							<div>
								<h3 class="mh-next__title font-headline-md text-headline-sm text-ink md:text-headline-md"><?php echo esc_html(mh_text($row['title'])); ?></h3>
								<p class="mt-2 max-w-xl font-body-lg text-body-lg text-on-surface-variant"><?php echo esc_html(mh_text($row['text'] ?? '')); ?></p>
							</div>
						</li>
					<?php endforeach; ?>
				</ol>
			</div>
		</section>
	<?php endif; ?>

	<?php if ($order): ?>
		<section class="w-full bg-sand py-14 lg:py-24" id="<?php echo esc_attr($id); ?>-order" aria-labelledby="<?php echo esc_attr($id); ?>-order-title">
			<div class="max-w-[1360px] mx-auto grid grid-cols-1 gap-12 px-4 md:px-8 lg:grid-cols-12 lg:gap-8">
				<div class="lg:col-span-7 lg:pe-10">
					<h2 id="<?php echo esc_attr($id); ?>-order-title" class="mh-checkout__title font-headline-lg text-headline-lg-mobile text-ink md:text-headline-lg"><?php esc_html_e('Order details', 'media-hub'); ?></h2>
					<div class="mh-summary mh-summary--light mt-8">
						<ul class="mh-summary__lines">
							<?php foreach ($order['lines'] as $row): ?>
								<?php echo $line($row); // phpcs:ignore WordPress.Security.EscapeOutput ?>
							<?php endforeach; ?>
						</ul>
						<dl class="mh-summary__totals">
							<div><dt><?php esc_html_e('Subtotal', 'media-hub'); ?></dt><dd><span><?php echo esc_html(mh_amount($order['subtotal'])); ?></span> <?php echo esc_html($currency); ?></dd></div>
							<?php if ($order['discount'] > 0): ?>
								<div><dt><?php echo esc_html($order['discount_label']); ?></dt><dd><span><?php echo esc_html(mh_amount($order['discount'])); ?></span>− <?php echo esc_html($currency); ?></dd></div>
							<?php endif; ?>
							<div class="mh-summary__total"><dt><?php esc_html_e('Total', 'media-hub'); ?></dt><dd><span><?php echo esc_html(mh_amount($order['total'])); ?></span> <span class="mh-summary__unit"><?php echo esc_html($currency); ?></span></dd></div>
						</dl>
					</div>
				</div>
				<div class="lg:col-span-5">
					<dl class="mh-details">
						<?php foreach ($details as [$label, $value, $attrs]): ?>
							<div><dt><?php echo esc_html($label); ?></dt><dd<?php echo $attrs; // phpcs:ignore WordPress.Security.EscapeOutput ?>><?php echo esc_html($value); ?></dd></div>
						<?php endforeach; ?>
					</dl>
					<div class="mt-10 flex flex-wrap items-center gap-x-7 gap-y-4">
						<?php if (is_array($band['received_button'] ?? null) && !empty($band['received_button']['title'])): ?>
							<a class="mh-spark inline-flex items-center gap-2.5 bg-primary-container px-8 py-4 font-label-lg text-label-lg text-on-primary transition-colors duration-200 hover:bg-primary" <?php echo mh_link_attrs($band['received_button']); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
								<span><?php echo esc_html($band['received_button']['title']); ?></span>
								<?php echo $bird; // phpcs:ignore WordPress.Security.EscapeOutput ?>
							</a>
						<?php endif; ?>
						<?php if (is_array($band['received_link'] ?? null) && !empty($band['received_link']['title'])): ?>
							<a class="font-label-lg text-label-lg text-ink underline decoration-brass decoration-2 underline-offset-8 transition-colors duration-200 hover:text-primary-container" <?php echo mh_link_attrs($band['received_link']); // phpcs:ignore WordPress.Security.EscapeOutput ?>><?php echo esc_html($band['received_link']['title']); ?></a>
						<?php endif; ?>
					</div>
				</div>
			</div>
		</section>
	<?php endif; ?>
	<?php
	return;
endif;

// ---- The pay-for-order view ----------------------------------------------------------------------------------
if (mh_shop_is_pay()):
	$pay = mh_shop_pay_order();
	$order = $pay ? $pay['order'] : null;
	$pay_title = WC()->query->get_endpoint_title('order-pay');
	$pay_title = $pay_title !== '' ? $pay_title : $page_title;
	$rows = $pay && $pay['can_pay'] ? mh_shop_payment_rows((int) $pay['id']) : [];
	?>
	<section class="w-full bg-canvas pt-10 pb-16 lg:pt-16 lg:pb-28" id="<?php echo esc_attr($id); ?>" data-band="checkout" data-view="pay" aria-labelledby="<?php echo esc_attr($title_id); ?>">
		<div class="max-w-[1360px] mx-auto px-4 md:px-8">
			<nav class="mh-enter font-label-lg text-label-lg text-on-surface-variant" aria-label="<?php esc_attr_e('Breadcrumb', 'media-hub'); ?>">
				<?php if ($services_url !== ''): ?>
					<a class="transition-colors duration-200 hover:text-ink" href="<?php echo esc_url($services_url); ?>"><?php echo esc_html($services_title); ?></a>
					<span class="mx-2 text-outline-variant" aria-hidden="true">/</span>
				<?php endif; ?>
				<span class="text-secondary"><?php echo esc_html($pay_title); ?></span>
			</nav>
			<div class="mt-6 flex flex-wrap items-end justify-between gap-x-10 gap-y-6">
				<h1 id="<?php echo esc_attr($title_id); ?>" class="mh-checkout__title mh-enter font-display-lg text-[2.5rem] font-bold tracking-[-0.02em] text-ink [--i:1] sm:text-[3.25rem] lg:text-[4rem]"><?php echo esc_html($pay_title); ?></h1>
				<?php $stages(1, 'mh-steps mh-enter [--i:2]'); ?>
			</div>

			<?php if (!$order || !$pay['can_pay']): ?>
				<?php // No order of this address to pay: one line, in the shop's own words, and the way on. ?>
				<div class="mt-10 bg-sand p-8 lg:mt-14 lg:p-14">
					<p class="max-w-xl font-body-lg text-body-lg text-on-surface-variant"><?php echo esc_html($order ? $pay['message'] : __('Sorry, this order is invalid and cannot be paid for.', 'woocommerce')); ?></p>
					<?php if ($order && !is_user_logged_in() && !current_user_can('pay_for_order', (int) $pay['id'])): ?>
						<a class="mh-spark mt-8 inline-flex items-center gap-2.5 bg-primary-container px-8 py-4 font-label-lg text-label-lg text-on-primary transition-colors duration-200 hover:bg-primary" href="<?php echo esc_url(wc_get_page_permalink('myaccount')); ?>">
							<span><?php echo esc_html(get_the_title(wc_get_page_id('myaccount'))); ?></span>
							<?php echo $bird; // phpcs:ignore WordPress.Security.EscapeOutput ?>
						</a>
					<?php elseif (is_array($band['empty_button'] ?? null) && !empty($band['empty_button']['title'])): ?>
						<a class="mh-spark mt-8 inline-flex items-center gap-2.5 bg-primary-container px-8 py-4 font-label-lg text-label-lg text-on-primary transition-colors duration-200 hover:bg-primary" <?php echo mh_link_attrs($band['empty_button']); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
							<span><?php echo esc_html($band['empty_button']['title']); ?></span>
							<?php echo $bird; // phpcs:ignore WordPress.Security.EscapeOutput ?>
						</a>
					<?php endif; ?>
				</div>
			<?php else: ?>
				<?php // The shop's own pay form (woocommerce_pay, its nonce, the chosen method, the terms), in the band's markup. ?>
				<form class="mt-10 grid grid-cols-1 gap-10 lg:mt-14 lg:grid-cols-12 lg:gap-8" method="post" novalidate data-pay-form>
					<input type="hidden" name="woocommerce_pay" value="1">
					<input type="hidden" name="terms-field" value="1">
					<?php wp_nonce_field('woocommerce-pay', 'woocommerce-pay-nonce'); ?>

					<aside class="lg:col-span-5 lg:col-start-8 lg:row-start-1" aria-labelledby="<?php echo esc_attr($id); ?>-summary-title">
						<div class="mh-summary bg-forest p-6 text-on-tertiary lg:sticky lg:top-28 lg:p-10">
							<div class="flex items-baseline justify-between gap-4">
								<h2 id="<?php echo esc_attr($id); ?>-summary-title" class="mh-checkout__title font-headline-md text-headline-sm md:text-headline-md"><?php esc_html_e('Your order', 'media-hub'); ?></h2>
								<span class="font-label-lg text-label-lg tabular-nums text-secondary-container" dir="ltr"><?php echo esc_html($order['ref']); ?></span>
							</div>
							<ul class="mh-summary__lines mt-6">
								<?php foreach ($order['lines'] as $row): ?>
									<?php echo $line($row); // phpcs:ignore WordPress.Security.EscapeOutput ?>
								<?php endforeach; ?>
							</ul>
							<dl class="mh-summary__totals">
								<div><dt><?php esc_html_e('Subtotal', 'media-hub'); ?></dt><dd><span><?php echo esc_html(mh_amount($order['subtotal'])); ?></span> <?php echo esc_html($currency); ?></dd></div>
								<?php if ($order['discount'] > 0): ?>
									<div><dt><?php echo esc_html($order['discount_label']); ?></dt><dd><span><?php echo esc_html(mh_amount($order['discount'])); ?></span>− <?php echo esc_html($currency); ?></dd></div>
								<?php endif; ?>
								<div class="mh-summary__total"><dt><?php esc_html_e('Total', 'media-hub'); ?></dt><dd><span><?php echo esc_html(mh_amount($order['total'])); ?></span> <span class="mh-summary__unit"><?php echo esc_html($currency); ?></span></dd></div>
							</dl>
							<?php if ($t('summary_note') !== ''): ?>
								<p class="mt-6 font-label-md text-label-md tabular-nums opacity-75"><?php echo esc_html($t('summary_note')); ?></p>
							<?php endif; ?>
						</div>
					</aside>

					<div class="lg:col-span-7 lg:col-start-1 lg:row-start-1 lg:pe-10">
						<div class="mh-step" role="radiogroup" aria-labelledby="<?php echo esc_attr($id); ?>-step-payment">
							<span class="mh-step__no" aria-hidden="true">01</span>
							<h2 class="mh-step__title" id="<?php echo esc_attr($id); ?>-step-payment"><?php esc_html_e('Payment method', 'media-hub'); ?></h2>
							<div class="mh-step__body grid gap-2">
								<?php $payment_rows($rows); ?>
							</div>
						</div>

						<div class="mh-step mh-step--close">
							<div class="mh-step__body">
								<?php $terms_box($id . '-terms-error'); ?>
								<div class="mt-8 flex flex-wrap items-center gap-x-8 gap-y-4">
									<button class="mh-spark inline-flex items-center gap-3 bg-primary-container px-8 py-4 font-label-lg text-label-lg text-on-primary transition-colors duration-200 hover:bg-primary aria-busy:cursor-progress aria-busy:opacity-70" type="submit">
										<span><?php echo esc_html(apply_filters('woocommerce_pay_order_button_text', __('Pay for order', 'woocommerce'))); ?></span>
										<span class="tabular-nums opacity-90"><span><?php echo esc_html(mh_amount($order['total'])); ?></span> <?php echo esc_html($currency); ?></span>
										<?php echo $bird; // phpcs:ignore WordPress.Security.EscapeOutput ?>
									</button>
									<?php $status($t('note')); ?>
								</div>
							</div>
						</div>
					</div>
				</form>
			<?php endif; ?>
		</div>
	</section>
	<?php
	return;
endif;

// ---- The checkout view -------------------------------------------------------------------------------------
$cart = mh_shop_cart();
$filled = (bool) $cart['lines'];
$form = (array) mh_site('request', []);
$rows = mh_shop_payment_rows();
$optional = '<span class="font-label-md text-label-md text-on-surface-variant">' . esc_html__('(optional)', 'media-hub') . '</span>';
?>
<section class="w-full bg-canvas pt-10 pb-16 lg:pt-16 lg:pb-28" id="<?php echo esc_attr($id); ?>" data-band="checkout" data-view="checkout" data-state="<?php echo $filled ? 'filled' : 'empty'; ?>" aria-labelledby="<?php echo esc_attr($title_id); ?>">
	<div class="max-w-[1360px] mx-auto px-4 md:px-8">
		<nav class="mh-enter font-label-lg text-label-lg text-on-surface-variant" aria-label="<?php esc_attr_e('Breadcrumb', 'media-hub'); ?>">
			<?php if ($services_url !== ''): ?>
				<a class="transition-colors duration-200 hover:text-ink" href="<?php echo esc_url($services_url); ?>"><?php echo esc_html($services_title); ?></a>
				<span class="mx-2 text-outline-variant" aria-hidden="true">/</span>
			<?php endif; ?>
			<span class="text-secondary"><?php echo esc_html($page_title); ?></span>
		</nav>
		<div class="mt-6 flex flex-wrap items-end justify-between gap-x-10 gap-y-6">
			<h1 id="<?php echo esc_attr($title_id); ?>" class="mh-checkout__title mh-enter font-display-lg text-[2.5rem] font-bold tracking-[-0.02em] text-ink [--i:1] sm:text-[3.25rem] lg:text-[4rem]"><?php echo esc_html($page_title); ?></h1>
			<?php $stages(1, 'mh-steps mh-enter [--i:2]'); ?>
		</div>

		<?php // Empty cart: shown in place of the form. ?>
		<div class="mt-10 bg-sand p-8 lg:mt-14 lg:p-14" data-checkout-empty<?php echo $filled ? ' hidden' : ''; ?>>
			<?php // A payment that failed for an order paid through its link comes back here with nothing in the cart: the reason shows here. ?>
			<?php if ($status_text !== ''): ?>
				<p class="mb-6 font-label-lg text-label-lg <?php echo $status_error ? 'text-error' : 'text-on-surface-variant'; ?>" role="status"><?php echo esc_html($status_text); ?></p>
			<?php endif; ?>
			<h2 class="font-headline-md text-headline-md text-ink"><?php echo esc_html($t('empty_heading')); ?></h2>
			<p class="mt-3 max-w-xl font-body-lg text-body-lg text-on-surface-variant"><?php echo esc_html($t('empty_text')); ?></p>
			<?php if (is_array($band['empty_button'] ?? null) && !empty($band['empty_button']['title'])): ?>
				<a class="mh-spark mt-8 inline-flex items-center gap-2.5 bg-primary-container px-8 py-4 font-label-lg text-label-lg text-on-primary transition-colors duration-200 hover:bg-primary" <?php echo mh_link_attrs($band['empty_button']); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
					<span><?php echo esc_html($band['empty_button']['title']); ?></span>
					<?php echo $bird; // phpcs:ignore WordPress.Security.EscapeOutput ?>
				</a>
			<?php endif; ?>
		</div>

		<form class="mt-10 grid grid-cols-1 gap-10 lg:mt-14 lg:grid-cols-12 lg:gap-8" method="post" novalidate data-checkout-form<?php echo $filled ? '' : ' hidden'; ?>
			data-send="<?php echo esc_url(WC_AJAX::get_endpoint('checkout')); ?>"
			data-received="<?php echo esc_url(wc_get_endpoint_url('order-received', '', wc_get_checkout_url())); ?>"
			data-error-send="<?php esc_attr_e('Your order could not be placed. Check your connection and try again.', 'media-hub'); ?>">
			<?php wp_nonce_field('woocommerce-process_checkout', 'woocommerce-process-checkout-nonce'); ?>
			<input type="hidden" name="terms-field" value="1">

			<?php // The order itself. First on phones, beside the form from 1024px, where it stays pinned. ?>
			<aside class="lg:col-span-5 lg:col-start-8 lg:row-start-1" aria-labelledby="<?php echo esc_attr($id); ?>-summary-title">
				<div class="mh-summary bg-forest p-6 text-on-tertiary lg:sticky lg:top-28 lg:p-10">
					<div class="flex items-baseline justify-between gap-4">
						<h2 id="<?php echo esc_attr($id); ?>-summary-title" class="mh-checkout__title font-headline-md text-headline-sm md:text-headline-md"><?php esc_html_e('Your order', 'media-hub'); ?></h2>
						<button class="font-label-lg text-label-lg underline decoration-secondary-container decoration-2 underline-offset-8 transition-colors duration-200 hover:text-secondary-container" type="button" data-checkout-edit><?php esc_html_e('Edit the order', 'media-hub'); ?></button>
					</div>
					<ul class="mh-summary__lines mt-6" data-checkout-lines>
						<?php foreach ($cart['lines'] as $row): ?>
							<?php echo $line($row); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<?php endforeach; ?>
					</ul>
					<template data-checkout-line>
						<li class="mh-summary__line">
							<span class="mh-summary__name" data-line-name></span>
							<span class="mh-summary__sum"><span data-line-total></span> <?php echo esc_html($currency); ?></span>
							<span class="mh-summary__qty"><span data-line-unit></span> <?php echo esc_html($currency); ?> × <span data-line-qty></span></span>
						</li>
					</template>
					<dl class="mh-summary__totals">
						<div><dt><?php esc_html_e('Subtotal', 'media-hub'); ?></dt><dd><span data-checkout-subtotal><?php echo esc_html(mh_amount($cart['subtotal'])); ?></span> <?php echo esc_html($currency); ?></dd></div>
						<div data-checkout-discount-row<?php echo $cart['discount'] > 0 ? '' : ' hidden'; ?>><dt data-checkout-discount-label data-label="<?php echo esc_attr($discount_label); ?>"><?php echo esc_html($cart['discount_label']); ?></dt><dd><span data-checkout-discount><?php echo esc_html(mh_amount($cart['discount'])); ?></span>− <?php echo esc_html($currency); ?></dd></div>
						<div class="mh-summary__total"><dt><?php esc_html_e('Total', 'media-hub'); ?></dt><dd><span data-checkout-total><?php echo esc_html(mh_amount($cart['total'])); ?></span> <span class="mh-summary__unit"><?php echo esc_html($currency); ?></span></dd></div>
					</dl>
					<?php if ($t('summary_note') !== ''): ?>
						<p class="mt-6 font-label-md text-label-md tabular-nums opacity-75"><?php echo esc_html($t('summary_note')); ?></p>
					<?php endif; ?>
				</div>
			</aside>

			<?php // The form, in three numbered parts. ?>
			<div class="lg:col-span-7 lg:col-start-1 lg:row-start-1 lg:pe-10">

				<div class="mh-step" role="group" aria-labelledby="<?php echo esc_attr($id); ?>-step-details">
					<span class="mh-step__no" aria-hidden="true">01</span>
					<h2 class="mh-step__title" id="<?php echo esc_attr($id); ?>-step-details"><?php esc_html_e('Your details', 'media-hub'); ?></h2>
					<div class="mh-step__body grid grid-cols-1 gap-5 md:grid-cols-2">
						<label class="flex flex-col gap-1.5">
							<span class="<?php echo esc_attr($label); ?>"><?php esc_html_e('Full name', 'media-hub'); ?></span>
							<input class="peer <?php echo esc_attr($field); ?>" name="billing_first_name" type="text" autocomplete="name" required aria-describedby="<?php echo esc_attr($id); ?>-name-error">
							<span class="<?php echo esc_attr($error); ?>" id="<?php echo esc_attr($id); ?>-name-error"><?php esc_html_e('Write your full name.', 'media-hub'); ?></span>
						</label>
						<label class="flex flex-col gap-1.5">
							<span class="<?php echo esc_attr($label); ?>"><?php esc_html_e('Organisation or company', 'media-hub'); ?> <?php echo $optional; // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
							<input class="<?php echo esc_attr($field); ?>" name="billing_company" type="text" autocomplete="organization">
						</label>
						<label class="flex flex-col gap-1.5">
							<span class="<?php echo esc_attr($label); ?>"><?php esc_html_e('Mobile number', 'media-hub'); ?></span>
							<input class="peer text-end tabular-nums <?php echo esc_attr($field); ?>" name="billing_phone" type="tel" inputmode="tel" dir="ltr" autocomplete="tel"
								placeholder="<?php echo esc_attr(mh_text($form['mobile_placeholder'] ?? '')); ?>" pattern="<?php echo esc_attr(apply_filters('media_hub_mobile_pattern', '(?:\+?966|0)?5\d{8}')); ?>"
								required aria-describedby="<?php echo esc_attr($id); ?>-mobile-error">
							<span class="<?php echo esc_attr($error); ?>" id="<?php echo esc_attr($id); ?>-mobile-error"><?php echo esc_html(mh_text($form['error_mobile'] ?? '')); ?></span>
						</label>
						<label class="flex flex-col gap-1.5">
							<span class="<?php echo esc_attr($label); ?>"><?php esc_html_e('Email', 'media-hub'); ?></span>
							<input class="peer text-end <?php echo esc_attr($field); ?>" name="billing_email" type="email" inputmode="email" dir="ltr" autocomplete="email" placeholder="name@example.com" required aria-describedby="<?php echo esc_attr($id); ?>-email-error">
							<span class="<?php echo esc_attr($error); ?>" id="<?php echo esc_attr($id); ?>-email-error"><?php esc_html_e('Write a valid email address.', 'media-hub'); ?></span>
						</label>
					</div>
				</div>

				<?php // Payment: a list of rows, one per method the shop offers. ?>
				<div class="mh-step" role="radiogroup" aria-labelledby="<?php echo esc_attr($id); ?>-step-payment">
					<span class="mh-step__no" aria-hidden="true">02</span>
					<h2 class="mh-step__title" id="<?php echo esc_attr($id); ?>-step-payment"><?php esc_html_e('Payment method', 'media-hub'); ?></h2>
					<div class="mh-step__body grid gap-2">
						<?php $payment_rows($rows); ?>
					</div>
				</div>

				<div class="mh-step" role="group" aria-labelledby="<?php echo esc_attr($id); ?>-step-notes">
					<span class="mh-step__no" aria-hidden="true">03</span>
					<h2 class="mh-step__title" id="<?php echo esc_attr($id); ?>-step-notes"><?php esc_html_e('Notes on the order', 'media-hub'); ?> <span class="font-label-md text-label-md font-normal text-on-surface-variant"><?php esc_html_e('(optional)', 'media-hub'); ?></span></h2>
					<div class="mh-step__body">
						<label class="flex flex-col gap-1.5">
							<span class="sr-only"><?php esc_html_e('Notes on the order', 'media-hub'); ?></span>
							<textarea class="<?php echo esc_attr($field); ?>" name="order_comments" rows="4" placeholder="<?php echo esc_attr($t('notes_placeholder')); ?>"></textarea>
						</label>
					</div>
				</div>

				<div class="mh-step mh-step--close">
					<div class="mh-step__body">
						<?php $terms_box($id . '-terms-error'); ?>
						<div class="mt-8 flex flex-wrap items-center gap-x-8 gap-y-4">
							<button class="mh-spark inline-flex items-center gap-3 bg-primary-container px-8 py-4 font-label-lg text-label-lg text-on-primary transition-colors duration-200 hover:bg-primary aria-busy:cursor-progress aria-busy:opacity-70" type="submit">
								<span><?php esc_html_e('Place the order', 'media-hub'); ?></span>
								<span class="tabular-nums opacity-90"><span data-checkout-pay-total><?php echo esc_html(mh_amount($cart['total'])); ?></span> <?php echo esc_html($currency); ?></span>
								<?php echo $bird; // phpcs:ignore WordPress.Security.EscapeOutput ?>
							</button>
							<?php $status($t('note')); ?>
						</div>
					</div>
				</div>

			</div>
		</form>
	</div>
</section>
