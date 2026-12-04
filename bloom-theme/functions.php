<?php
/**
 * Bloom Get Started theme functions.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function bloom_get_started_setup() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
}
add_action( 'after_setup_theme', 'bloom_get_started_setup' );

function bloom_get_started_assets() {
	wp_enqueue_style(
		'bloom-get-started',
		get_stylesheet_uri(),
		array(),
		wp_get_theme()->get( 'Version' )
	);
}
add_action( 'wp_enqueue_scripts', 'bloom_get_started_assets' );

/**
 * Update these values with Bloom's verified public business details.
 * Keep address and phone consistent with the website's Google Business Profile.
 */
function bloom_business_details() {
	return array(
		'name'    => 'Bloom Home Services',
		'phone'   => '', // Example format: +1-555-555-5555
		'address' => array(
			'street'  => '',
			'city'    => '',
			'region'  => '',
			'postal'  => '',
			'country' => '',
		),
		'url'     => home_url( '/get-started/' ),
	);
}

/**
 * Page-specific description and structured data.
 * WordPress core handles the document title through title-tag support.
 */
function bloom_get_started_head_metadata() {
	if ( ! is_page_template( 'page-templates/page-get-started.php' ) ) {
		return;
	}

	$description = 'Getting started with Bloom Home Services is simple. Share a few details in our intake form and our team will follow up about the next steps.';
	echo '<meta name="description" content="' . esc_attr( $description ) . '">' . "\n";

	$business = bloom_business_details();
	$schema   = array(
		'@context'    => 'https://schema.org',
		'@type'       => 'HomeAndConstructionBusiness',
		'name'        => $business['name'],
		'url'         => $business['url'],
		'description' => $description,
	);

	if ( ! empty( $business['phone'] ) ) {
		$schema['telephone'] = $business['phone'];
	}

	$address = array_filter( $business['address'] );
	if ( ! empty( $address ) ) {
		$schema['address'] = array(
			'@type'           => 'PostalAddress',
			'streetAddress'   => $business['address']['street'],
			'addressLocality' => $business['address']['city'],
			'addressRegion'   => $business['address']['region'],
			'postalCode'      => $business['address']['postal'],
			'addressCountry'  => $business['address']['country'],
		);
	}

	$faq_schema = array(
		'@context'   => 'https://schema.org',
		'@type'      => 'FAQPage',
		'mainEntity' => array(
			array( '@type' => 'Question', 'name' => 'How do I get started with Bloom?', 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => 'Complete the Bloom intake form with your contact details and a few details about your needs. The Bloom team will review your enquiry and follow up about the next steps.' ) ),
			array( '@type' => 'Question', 'name' => 'What information should I have ready?', 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => 'Have your contact details, postcode and any relevant funding information ready. You can also tell Bloom when you would prefer a call.' ) ),
			array( '@type' => 'Question', 'name' => 'How will Bloom contact me?', 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => 'Bloom will use the contact details and preferred call time you provide in the intake form to follow up about your enquiry.' ) ),
			array( '@type' => 'Question', 'name' => 'Do I need to know my funding options before contacting Bloom?', 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => 'No. Share your current funding status or type if you know it. If you are unsure, indicate that in the form so the team can discuss the next steps with you.' ) ),
			array( '@type' => 'Question', 'name' => 'Can I call Bloom instead of using the form?', 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => 'Yes. Use the phone number in the page footer to call Bloom directly during its business hours.' ) ),
		),
	);

	echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
	echo '<script type="application/ld+json">' . wp_json_encode( $faq_schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
}
add_action( 'wp_head', 'bloom_get_started_head_metadata', 1 );

/**
 * Preload the local hero image to help the browser discover it early.
 */
function bloom_get_started_preload_hero() {
	if ( is_page_template( 'page-templates/page-get-started.php' ) ) {
		$image_url = get_theme_file_uri( '/assets/images/bloom-home-hero.svg' );
		echo '<link rel="preload" as="image" href="' . esc_url( $image_url ) . '" fetchpriority="high">' . "\n";
	}
}
add_action( 'wp_head', 'bloom_get_started_preload_hero', 2 );
