<?php $business = bloom_business_details(); ?>
<footer class="site-footer">
	<div class="container footer-inner">
		<div>
			<p class="footer-name"><?php echo esc_html( $business['name'] ); ?></p>
			<address>
				<?php
				$address_parts = array_filter( $business['address'] );
				echo esc_html( implode( ', ', $address_parts ) );
				?>
			</address>
		</div>
		<div class="footer-contact">
			<?php if ( ! empty( $business['phone'] ) ) : ?>
				<p class="footer-meta">Call Bloom</p>
				<a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $business['phone'] ) ); ?>">
					<?php echo esc_html( $business['phone'] ); ?>
				</a>
			<?php else : ?>
				<p class="footer-meta">Add Bloom's public phone number in <code>functions.php</code>.</p>
			<?php endif; ?>
		</div>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
