<?php
/**
 * Template Name: Bloom Get Started
 * Template Post Type: page
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();
$hero_image = get_theme_file_uri( '/assets/images/bloom-home-hero.svg' );
?>
<main id="main-content">
	<section class="hero" aria-labelledby="page-title">
		<div class="container hero-grid">
			<div class="hero-copy">
				<p class="eyebrow">Your next step starts here</p>
				<h1 id="page-title">Get started with Bloom</h1>
				<p>Getting started with Bloom is simple. Complete our short intake form with a few details about yourself and what you need. Our team will review your enquiry and contact you about the next steps.</p>
				<a class="button" href="#bloom-intake">Complete the intake form</a>
			</div>
			<div class="hero-art">
				<img
					src="<?php echo esc_url( $hero_image ); ?>"
					width="960"
					height="720"
					alt="A welcoming home surrounded by green plants"
					fetchpriority="high"
					decoding="async"
					/>
			</div>
		</div>
	</section>

	<section class="section" aria-labelledby="intro-title">
		<div class="container intro">
			<h2 id="intro-title">A simple way to begin</h2>
			<p>Start by sharing your contact details, postcode and a little information about your circumstances. The form also lets you tell us about your funding status and the best time to call, so the Bloom team can make its follow-up more useful.</p>
		</div>
	</section>

	<section class="section form-section" id="bloom-intake" aria-labelledby="form-title">
		<div class="container">
			<div class="section-heading">
				<h2 id="form-title">Tell us a little about yourself</h2>
				<p>Complete the form below and Bloom will be in touch about what happens next.</p>
			</div>
			<div class="bloom-form-wrap">
				<?php echo do_shortcode( '[bloom_intake]' ); // Existing plugin owns form markup, validation and submission. ?>
			</div>
		</div>
	</section>

	<section class="section" aria-labelledby="faq-title">
		<div class="container">
			<div class="section-heading">
				<h2 id="faq-title">Frequently asked questions</h2>
				<p>Quick answers to help you feel confident about contacting Bloom.</p>
			</div>
			<div class="faq-list">
				<article class="faq-item">
					<h3>How do I get started with Bloom?</h3>
					<p>Complete the intake form with your contact details and a few details about your needs. The Bloom team will review your enquiry and follow up about the next steps.</p>
				</article>
				<article class="faq-item">
					<h3>What information should I have ready?</h3>
					<p>Have your contact details, postcode and any relevant funding information ready. You can also tell Bloom when you would prefer a call.</p>
				</article>
				<article class="faq-item">
					<h3>How will Bloom contact me?</h3>
					<p>Bloom will use the contact details and preferred call time you provide in the intake form to follow up about your enquiry.</p>
				</article>
				<article class="faq-item">
					<h3>Do I need to know my funding options before contacting Bloom?</h3>
					<p>No. Share your current funding status or type if you know it. If you are unsure, indicate that in the form so the team can discuss the next steps with you.</p>
				</article>
				<article class="faq-item">
					<h3>Can I call Bloom instead of using the form?</h3>
					<p>Yes. Use the phone number in the page footer to call Bloom directly during its business hours.</p>
				</article>
			</div>
		</div>
	</section>
</main>
<?php get_footer(); ?>
