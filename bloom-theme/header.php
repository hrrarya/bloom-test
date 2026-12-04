<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link screen-reader-text" href="#main-content"><?php esc_html_e( 'Skip to content', 'bloom-get-started' ); ?></a>
<header class="site-header">
	<div class="container header-inner">
		<a class="brand" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Bloom', 'bloom-get-started' ); ?></a>
		<?php $business = bloom_business_details(); ?>
		<?php if ( ! empty( $business['phone'] ) ) : ?>
			<a class="header-call" href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $business['phone'] ) ); ?>">
				<?php echo esc_html( $business['phone'] ); ?>
			</a>
		<?php endif; ?>
	</div>
</header>
