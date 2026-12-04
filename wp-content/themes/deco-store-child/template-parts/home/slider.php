<?php
/**
 * Homepage slider: up to three slides from the Customizer (headline, coloured
 * second line, text, button, image). With one slide it is a plain hero.
 * Behaviour (auto-advance, pause, dots, swipe) lives in assets/js/slider.js;
 * without JavaScript the dots are links that show their slide.
 *
 * @package DecoStoreChild
 */

defined( 'ABSPATH' ) || exit;

$ds_slides = ds_child_slides();
$ds_count  = count( $ds_slides );
if ( ! $ds_count ) {
	return;
}
?>
<section class="ds-slider<?php echo $ds_count > 1 ? ' ds-slider--multi' : ''; ?>" aria-roledescription="<?php esc_attr_e( 'عرض متتابع', 'deco-store-child' ); ?>" aria-label="<?php esc_attr_e( 'واجهة المتجر', 'deco-store-child' ); ?>" data-ds-slider>
	<div class="ds-slider__track" aria-live="off">
		<?php foreach ( $ds_slides as $ds_i => $ds_slide ) : ?>
			<?php $ds_tag = 0 === $ds_i ? 'h1' : 'h2'; ?>
			<div class="ds-slide<?php echo 0 === $ds_i ? ' is-active' : ''; ?>" id="ds-slide-<?php echo esc_attr( (string) ( $ds_i + 1 ) ); ?>" role="group" aria-roledescription="<?php esc_attr_e( 'شريحة', 'deco-store-child' ); ?>" aria-label="<?php /* translators: 1: slide number, 2: number of slides. */ echo esc_attr( sprintf( __( '%1$d من %2$d', 'deco-store-child' ), $ds_i + 1, $ds_count ) ); ?>">
				<div class="ds-container ds-slide__inner">
					<div class="ds-slide__text">
						<<?php echo esc_html( $ds_tag ); ?> class="ds-slide__title">
							<span class="ds-slide__line"><?php echo esc_html( $ds_slide['title'] ); ?></span>
							<?php if ( '' !== $ds_slide['accent'] ) : ?>
								<span class="ds-slide__line ds-slide__line--accent"><?php echo esc_html( $ds_slide['accent'] ); ?></span>
							<?php endif; ?>
						</<?php echo esc_html( $ds_tag ); ?>>
						<?php if ( '' !== $ds_slide['text'] ) : ?>
							<p class="ds-slide__sub"><?php echo esc_html( $ds_slide['text'] ); ?></p>
						<?php endif; ?>
						<?php if ( '' !== $ds_slide['cta'] && '' !== $ds_slide['url'] ) : ?>
							<a class="ds-btn ds-btn--light ds-btn--lg ds-slide__cta" href="<?php echo esc_url( $ds_slide['url'] ); ?>">
								<?php ds_child_the_icon( 'cart' ); ?>
								<span><?php echo esc_html( $ds_slide['cta'] ); ?></span>
							</a>
						<?php endif; ?>
					</div>
					<div class="ds-slide__media">
						<?php
						echo wp_get_attachment_image(
							$ds_slide['image'],
							'large',
							false,
							array(
								'class'         => 'ds-slide__image',
								'alt'           => '',
								'loading'       => 0 === $ds_i ? 'eager' : 'lazy',
								'fetchpriority' => 0 === $ds_i ? 'high' : 'low',
								'sizes'         => '(min-width: 768px) 50vw, 45vw',
							)
						);
						?>
					</div>
				</div>
			</div>
		<?php endforeach; ?>
	</div>
	<?php if ( $ds_count > 1 ) : ?>
		<div class="ds-slider__controls">
			<button type="button" class="ds-slider__toggle" data-ds-slider-toggle aria-label="<?php esc_attr_e( 'إيقاف التمرير التلقائي', 'deco-store-child' ); ?>" data-label-pause="<?php esc_attr_e( 'إيقاف التمرير التلقائي', 'deco-store-child' ); ?>" data-label-play="<?php esc_attr_e( 'تشغيل التمرير التلقائي', 'deco-store-child' ); ?>" hidden>
				<span class="ds-slider__icon-pause"><?php ds_child_the_icon( 'pause' ); ?></span>
				<span class="ds-slider__icon-play"><?php ds_child_the_icon( 'play' ); ?></span>
			</button>
			<ol class="ds-slider__dots">
				<?php for ( $ds_n = 1; $ds_n <= $ds_count; $ds_n++ ) : ?>
					<li><a class="ds-slider__dot<?php echo 1 === $ds_n ? ' is-active' : ''; ?>" href="#ds-slide-<?php echo esc_attr( (string) $ds_n ); ?>" data-ds-slide-to="<?php echo esc_attr( (string) ( $ds_n - 1 ) ); ?>"<?php echo 1 === $ds_n ? ' aria-current="true"' : ''; ?>><span class="screen-reader-text"><?php /* translators: %d: slide number. */ echo esc_html( sprintf( __( 'الشريحة %d', 'deco-store-child' ), $ds_n ) ); ?></span></a></li>
				<?php endfor; ?>
			</ol>
		</div>
	<?php endif; ?>
</section>
