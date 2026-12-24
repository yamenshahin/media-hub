<?php
/**
 * Band: form — a heading with a stroke under one word beside the contact form, in the request sheet's language
 * (white sheet, sand fields). The two ways to be contacted are chips, the file field is one wide control.
 *
 * Sending: the form posts to the receiving form picked on the band (inc/forms.php), which validates it, keeps the
 * entry and sends the notification with the files attached. The button shows its "sent" state only once that has
 * happened; a field the receiving form refuses is marked, and the line beside the button says why
 * (data-form-status). The names of the chosen files show beside the file button (assets/js/site.js, "Band: form").
 *
 * $args: see inc/bands.php. Fields: heading (*word* marks the underlined word), sender (the receiving form), labels
 * (first_name, last_name, email, phone, method, method_whatsapp, method_email, files, files_button, details, note,
 * submit, sent).
 */

if (!defined('ABSPATH')) {
	exit;
}

$band = $args['band'];
$title_id = $args['id'] . '-title';
$files_id = $args['id'] . '-files';
$labels = (array) ($band['labels'] ?? []);
$t = static fn(string $key): string => mh_text($labels[$key] ?? '');

$label = 'font-label-lg text-label-lg text-ink';
$field = 'bg-sand px-4 py-3.5 font-body-md text-body-md text-ink placeholder:text-outline aria-[invalid=true]:bg-error-container';
$sender = (int) ($band['sender'] ?? 0);
$ring = 'has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-primary-container';
$chip = 'cursor-pointer bg-sand px-6 py-3 font-label-lg text-label-lg text-ink transition-colors hover:bg-surface-container-high has-[:checked]:bg-primary-container has-[:checked]:text-on-primary ' . $ring;
$methods = array_filter(['whatsapp' => $t('method_whatsapp'), 'email' => $t('method_email')], 'strlen');
?>
<section class="mh-band w-full py-16 lg:py-28" id="<?php echo esc_attr($args['id']); ?>" data-band="form" data-tone="<?php echo esc_attr($args['tone']); ?>" aria-labelledby="<?php echo esc_attr($title_id); ?>">
	<div class="max-w-[1360px] mx-auto px-4 md:px-8 lg:grid lg:grid-cols-12 lg:gap-x-16">

		<div class="lg:col-span-4">
			<h2 id="<?php echo esc_attr($title_id); ?>" class="font-display-lg text-display-lg-mobile leading-[1.3] text-ink md:text-display-lg md:leading-[1.3] lg:sticky lg:top-28" data-mh-inview="once"><?php echo mh_stroke($band['heading'] ?? ''); // phpcs:ignore WordPress.Security.EscapeOutput ?></h2>
		</div>

		<form class="mt-10 grid grid-cols-1 gap-5 bg-surface-container-lowest p-6 sm:p-10 md:grid-cols-2 lg:col-span-8 lg:mt-0" method="post" enctype="multipart/form-data" novalidate data-contact-form aria-labelledby="<?php echo esc_attr($title_id); ?>" <?php echo mh_form_attrs($sender); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			data-error-send="<?php esc_attr_e('Your message could not be sent. Check your connection and try again.', 'media-hub'); ?>">
			<?php mh_form_fields($sender); ?>

			<label class="flex flex-col gap-1.5">
				<span class="<?php echo esc_attr($label); ?>"><?php echo esc_html($t('first_name')); ?></span>
				<input class="<?php echo esc_attr($field); ?>" name="first_name" type="text" autocomplete="given-name">
			</label>

			<label class="flex flex-col gap-1.5">
				<span class="<?php echo esc_attr($label); ?>"><?php echo esc_html($t('last_name')); ?></span>
				<input class="<?php echo esc_attr($field); ?>" name="last_name" type="text" autocomplete="family-name">
			</label>

			<label class="flex flex-col gap-1.5">
				<span class="<?php echo esc_attr($label); ?>"><?php echo esc_html($t('email')); ?></span>
				<input class="bg-sand px-4 py-3.5 text-end font-body-md text-body-md text-ink placeholder:text-outline aria-[invalid=true]:bg-error-container" name="email" type="email" dir="ltr" autocomplete="email">
			</label>

			<label class="flex flex-col gap-1.5">
				<span class="<?php echo esc_attr($label); ?>"><?php echo esc_html($t('phone')); ?></span>
				<input class="bg-sand px-4 py-3.5 text-end font-body-md text-body-md text-ink tabular-nums placeholder:text-outline aria-[invalid=true]:bg-error-container" name="phone" type="tel" inputmode="tel" dir="ltr" autocomplete="tel">
			</label>

			<?php if ($methods): ?>
				<fieldset class="md:col-span-2">
					<legend class="<?php echo esc_attr($label); ?>"><?php echo esc_html($t('method')); ?></legend>
					<div class="mt-2 flex flex-wrap gap-3">
						<?php foreach ($methods as $value => $text): ?>
							<label class="<?php echo esc_attr($chip); ?>">
								<input class="sr-only" type="checkbox" name="method[]" value="<?php echo esc_attr($value); ?>">
								<span><?php echo esc_html($text); ?></span>
							</label>
						<?php endforeach; ?>
					</div>
				</fieldset>
			<?php endif; ?>

			<div class="flex flex-col gap-1.5 md:col-span-2">
				<span class="<?php echo esc_attr($label); ?>" id="<?php echo esc_attr($files_id); ?>"><?php echo esc_html($t('files')); ?></span>
				<label class="flex cursor-pointer items-center justify-end gap-4 bg-sand px-4 py-3 transition-colors hover:bg-surface-container-high <?php echo esc_attr($ring); ?>">
					<input class="sr-only" type="file" name="files[]" multiple aria-labelledby="<?php echo esc_attr($files_id); ?>">
					<?php // The names of the chosen files; not there until some are chosen. ?>
					<span class="me-auto min-w-0 truncate font-body-sm text-body-sm text-on-surface-variant" data-file-names hidden></span>
					<span class="bg-ink px-5 py-2.5 font-label-lg text-label-lg whitespace-nowrap text-surface"><?php echo esc_html($t('files_button')); ?></span>
				</label>
			</div>

			<label class="flex flex-col gap-1.5 md:col-span-2">
				<span class="<?php echo esc_attr($label); ?>"><?php echo esc_html($t('details')); ?></span>
				<textarea class="<?php echo esc_attr($field); ?>" name="details" rows="4"></textarea>
			</label>

			<div class="flex flex-wrap items-center justify-between gap-3 md:col-span-2">
				<p class="font-label-md text-label-md text-on-surface-variant data-[state=error]:text-error" data-form-status role="status"><?php echo esc_html($t('note')); ?></p>
				<button class="mh-spark group/send inline-flex items-center gap-2.5 bg-primary-container px-8 py-4 font-label-lg text-label-lg text-on-primary transition-colors duration-200 hover:bg-primary aria-busy:cursor-progress aria-busy:opacity-70 data-[state=sent]:bg-brass data-[state=sent]:text-ink" type="submit">
					<span data-sent-label="<?php echo esc_attr($t('sent')); ?>"><?php echo esc_html($t('submit')); ?></span>
					<?php echo mh_bird('mh-bird h-3 w-auto shrink-0 text-secondary-fixed group-data-[state=sent]/send:text-ink'); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				</button>
			</div>

		</form>
	</div>
</section>
