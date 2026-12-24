<?php
/**
 * The quick-request sheet: form → instant confirmation card. One per page, printed inside the band that closes
 * the page. Its wording comes from Site facts → Request form.
 *
 * It opens from the band's own button ([data-request-open]) and from every link to the band; such a link can
 * prefill it with data-request-type / data-request-note (the mini-cart checkout sends the cart summary).
 * data-request-scroll: a hand-off lands on the band with the sheet already open. data-request-fresh: a link with
 * no note clears the note left by an earlier link.
 *
 * Sending: the form posts to the receiving form named under Site facts → Request form (inc/forms.php), which
 * validates it, keeps the entry and sends the notification. The confirmation card shows only once that has
 * happened; when it cannot, the line beside the button says so (data-form-status) and the form stays as filled in.
 *
 * $args: variant ('boxed': the split closer's sheet, whose confirmation carries a check mark and a link back to the
 * packages); sheet_class (classes of the white sheet); scroll (where a hand-off lands: 'band', the default, or 'panel',
 * the sheet itself, for a band whose top sits well above it).
 */

if (!defined('ABSPATH')) {
	exit;
}

$form = mh_site('request', []);
$t = static fn(string $key): string => mh_text($form[$key] ?? '');
$types = array_filter((array) ($form['types'] ?? []), static fn($type) => !empty($type['value']) && !empty($type['label']));
$field = 'bg-sand px-4 py-3 font-body-md text-body-md text-ink placeholder:text-outline aria-[invalid=true]:bg-error-container';
$label = 'font-label-lg text-label-lg text-ink';
$error = 'hidden font-label-md text-label-md text-error peer-aria-[invalid=true]:block';
$term = 'font-label-md text-label-md text-on-surface-variant';
$boxed = ($args['variant'] ?? '') === 'boxed';
$sender = (int) ($form['sender'] ?? 0);
?>
<div class="mh-collapse" id="request-panel" data-request-panel data-open="false" data-request-scroll="<?php echo esc_attr($args['scroll'] ?? 'band'); ?>" data-request-fresh="true">
	<div class="mh-collapse__clip">
		<div class="<?php echo esc_attr($args['sheet_class'] ?? 'mt-8 bg-surface-container-lowest p-6 text-ink sm:p-10'); ?>">

			<form class="grid grid-cols-1 gap-5 md:grid-cols-2" id="request-form" method="post" data-request-form novalidate aria-labelledby="request-title" <?php echo mh_form_attrs($sender); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					data-error-send="<?php esc_attr_e('Your request could not be sent. Check your connection and try again.', 'media-hub'); ?>">
					<?php mh_form_fields($sender); ?>
				<div class="flex items-start justify-between gap-4 md:col-span-2">
					<div>
						<h3 class="font-headline-sm text-headline-sm text-ink" id="request-title"><?php echo esc_html($t('title')); ?></h3>
						<p class="mt-1 font-body-sm text-body-sm text-on-surface-variant"><?php echo esc_html($t('intro')); ?></p>
					</div>
					<button class="flex size-9 shrink-0 items-center justify-center text-ink duration-200 hover:bg-surface-container-high <?php echo $boxed ? 'bg-surface-container transition active:scale-95' : 'bg-sand transition-colors'; ?>" type="button"
						data-request-close aria-label="<?php esc_attr_e('Close the request form', 'media-hub'); ?>">
						<span class="text-[1.25rem] leading-none" aria-hidden="true">×</span>
					</button>
				</div>

				<label class="flex flex-col gap-1.5">
					<span class="<?php echo esc_attr($label); ?>"><?php echo esc_html($t('label_name')); ?></span>
					<input class="peer <?php echo esc_attr($field); ?>" id="request-name" name="client_name" type="text" autocomplete="organization" required aria-describedby="request-name-error">
					<span class="<?php echo esc_attr($error); ?>" id="request-name-error"><?php echo esc_html($t('error_name')); ?></span>
				</label>

				<label class="flex flex-col gap-1.5">
					<span class="<?php echo esc_attr($label); ?>"><?php echo esc_html($t('label_mobile')); ?></span>
					<?php // pattern: the mobile format the script accepts (spaces and dashes are ignored). Change it with the filter. ?>
					<input class="peer text-end tabular-nums <?php echo esc_attr($field); ?>" id="request-mobile" name="mobile" type="tel" inputmode="tel" dir="ltr" autocomplete="tel"
						placeholder="<?php echo esc_attr($t('mobile_placeholder')); ?>" pattern="<?php echo esc_attr(apply_filters('media_hub_mobile_pattern', '(?:\+?966|0)?5\d{8}')); ?>"
						required aria-describedby="request-mobile-error">
					<span class="<?php echo esc_attr($error); ?>" id="request-mobile-error"><?php echo esc_html($t('error_mobile')); ?></span>
				</label>

				<label class="flex flex-col gap-1.5 md:col-span-2">
					<span class="<?php echo esc_attr($label); ?>"><?php echo esc_html($t('label_type')); ?></span>
					<select class="<?php echo esc_attr($field); ?>" id="request-type" name="request_type">
						<?php foreach ($types as $type): ?>
							<option value="<?php echo esc_attr($type['value']); ?>"><?php echo esc_html(mh_text($type['label'])); ?></option>
						<?php endforeach; ?>
					</select>
				</label>

				<label class="flex flex-col gap-1.5 md:col-span-2">
					<span class="<?php echo esc_attr($label); ?>"><?php echo esc_html($t('label_summary')); ?></span>
					<textarea class="<?php echo esc_attr($field); ?>" id="request-summary" name="summary" rows="3" placeholder="<?php echo esc_attr($t('summary_placeholder')); ?>"></textarea>
				</label>

				<div class="flex flex-wrap items-center justify-between gap-3 md:col-span-2">
					<p class="font-label-md text-label-md text-on-surface-variant data-[state=error]:text-error" data-form-status role="status"><?php echo esc_html($t('note')); ?></p>
					<button class="mh-spark inline-flex items-center gap-2 bg-primary-container px-6 py-3 font-label-lg text-label-lg text-on-primary duration-200 hover:bg-primary aria-busy:cursor-progress aria-busy:opacity-70 <?php echo $boxed ? 'transition active:scale-[0.98]' : 'transition-colors'; ?>" type="submit">
						<span><?php echo esc_html($t('submit_label')); ?></span>
						<?php echo mh_bird(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					</button>
				</div>
			</form>

			<?php // Confirmation card (filled by the script after a valid submit). ?>
			<div class="flex flex-col gap-5" id="request-confirm" data-request-confirm hidden>
				<?php if ($boxed): ?>
					<div class="flex items-start gap-4">
						<span class="flex size-12 shrink-0 items-center justify-center bg-primary-container text-on-primary">
							<?php echo mh_icon('check_circle', 'size-6'); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						</span>
				<?php endif; ?>
				<div>
					<h3 class="font-headline-sm text-headline-sm text-ink focus-visible:outline-none" data-request-confirm-title tabindex="-1"><?php echo esc_html($t('confirm_title')); ?></h3>
					<p class="mt-1 font-body-sm text-body-sm text-on-surface-variant"><?php echo esc_html($t('confirm_ref_label')); ?> <span class="font-label-lg text-label-lg text-primary-container tabular-nums" dir="ltr" data-confirm="ref"></span> — <?php echo esc_html($t('confirm_text')); ?></p>
				</div>
				<?php if ($boxed): ?>
					</div>
				<?php endif; ?>
				<dl class="grid grid-cols-1 gap-x-8 gap-y-3 bg-sand p-5 font-body-sm text-body-sm sm:grid-cols-2">
					<div><dt class="<?php echo esc_attr($term); ?>"><?php echo esc_html($t('confirm_label_name')); ?></dt><dd class="text-ink" data-confirm="name"></dd></div>
					<div><dt class="<?php echo esc_attr($term); ?>"><?php echo esc_html($t('confirm_label_mobile')); ?></dt><dd class="text-end text-ink tabular-nums" dir="ltr" data-confirm="mobile"></dd></div>
					<div class="sm:col-span-2"><dt class="<?php echo esc_attr($term); ?>"><?php echo esc_html($t('label_type')); ?></dt><dd class="text-ink" data-confirm="type"></dd></div>
					<div class="sm:col-span-2"><dt class="<?php echo esc_attr($term); ?>"><?php echo esc_html($t('label_summary')); ?></dt><dd class="whitespace-pre-line text-ink" data-confirm="summary" data-empty="<?php echo esc_attr($t('confirm_empty')); ?>"></dd></div>
				</dl>
				<?php if ($boxed): ?>
					<div class="flex flex-wrap items-center gap-3">
						<a class="bg-primary-container px-5 py-2.5 font-label-lg text-label-lg text-on-primary transition-colors hover:bg-primary" href="<?php echo esc_url(mh_band_url('packages')); ?>"><?php echo esc_html($t('confirm_link_label')); ?></a>
						<button class="bg-sand px-5 py-2.5 font-label-lg text-label-lg text-ink transition-colors hover:bg-surface-container-high" type="button" data-request-reset><?php echo esc_html($t('reset_label')); ?></button>
					</div>
				<?php else: ?>
					<div>
						<button class="bg-ink px-5 py-2.5 font-label-lg text-label-lg text-surface transition-colors hover:bg-primary-container" type="button" data-request-reset><?php echo esc_html($t('reset_label')); ?></button>
					</div>
				<?php endif; ?>
			</div>

		</div>
	</div>
</div>
