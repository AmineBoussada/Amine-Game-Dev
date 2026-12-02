<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<section class="section section--steel" id="methode">
	<div class="container">
		<header class="section-head" data-reveal>
			<span class="kicker kicker--dark"><?php dz_e( 'process_kicker' ); ?></span>
			<h2><?php dz_e( 'process_title' ); ?></h2>
		</header>
		<div class="steps">
			<div class="steps-line"><i></i></div>
			<?php for ( $n = 1; $n <= 4; $n++ ) : ?>
			<div class="step" data-reveal>
				<span class="step-dot"><?php echo (int) $n; ?></span>
				<h3><?php dz_e( "step{$n}" ); ?></h3>
				<p><?php dz_e( "step{$n}_d" ); ?></p>
			</div>
			<?php endfor; ?>
		</div>
	</div>
</section>
