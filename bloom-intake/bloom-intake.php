<?php
/**
 * Plugin Name: Bloom Intake Form
 * Description: New client intake form for Bloom Home Services. Saves enquiries and sends them to HubSpot.
 * Version: 1.0.1
 * Author: Previous Developer
 * text-domain: bloom-intake
 *
 * NOTE FOR CANDIDATES: This plugin was written by a previous developer and is live on the
 * Bloom website. The client says "it mostly works" but they have had complaints.
 * Your job: review it, fix it and improve it. See TASK-BRIEF in the brief document.
 */

// HubSpot settings
$hubspot_token = get_option( 'bif_hubspot_token', '' );
define( 'BLOOM_NOTIFY_EMAIL', get_option( 'bif_notify_email', '' ) );
define( 'BLOOM_INTAKE_VERSION', '1.0.1' );


/*
-------------------------------------------------------------------------
 * Database table
 * ---------------------------------------------------------------------- */

if ( ! function_exists( 'bif_create_table' ) ) {
	/**
	 * Create the enquiries table.
	 */
	function bif_create_table() {
		global $wpdb;
		$table = $wpdb->prefix . 'bloom_enquiries';

		$sql = "CREATE TABLE $table (
			id mediumint(9) NOT NULL AUTO_INCREMENT,
			name varchar(100) NOT NULL,
			email varchar(100) NOT NULL,
			phone varchar(30) NOT NULL,
			postcode varchar(10),
			funding_status varchar(50),
			funding_type varchar(50),
			call_time varchar(50),
			crm_synced tinyint(1) NOT NULL DEFAULT 0,
			created_at datetime DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id)
		);";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
	}
	add_action( 'init', 'bif_create_table' );
}

if ( ! function_exists( 'bif_db_migration_task' ) ) {
	/**
	 * Run one-off database migrations for older installs.
	 */
	function bif_db_migration_task() {
		global $wpdb;
		$table = $wpdb->prefix . 'bloom_enquiries';

		$col = $wpdb->get_row( $wpdb->prepare( 'SHOW COLUMNS FROM %i LIKE %s', $table, 'phone' ) );

		if ( $col && false !== strpos( strtolower( $col->Type ), 'int' ) ) {
			$wpdb->query( $wpdb->prepare( 'ALTER TABLE %i MODIFY phone varchar(30) NOT NULL', $table ) );
		}

		$col = $wpdb->get_row( $wpdb->prepare( 'SHOW COLUMNS FROM %i LIKE %s', $table, 'crm_synced' ) );

		if ( ! $col ) {
			$wpdb->query( $wpdb->prepare( 'ALTER TABLE %i ADD COLUMN crm_synced tinyint(1) NOT NULL DEFAULT 0 AFTER call_time', $table ) );
		}
	}
}

if ( ! function_exists( 'bif_upgrade_tasks' ) ) {
	/**
	 * Trigger migration tasks when upgrading from an older version.
	 */
	function bif_upgrade_tasks() {
		if ( version_compare( '1.0.0', BLOOM_INTAKE_VERSION ) < 0 ) {
			bif_db_migration_task();
		}
	}
	add_action( 'plugins_loaded', 'bif_upgrade_tasks' );
}


/*
-------------------------------------------------------------------------
 * Assets
 * ---------------------------------------------------------------------- */

if ( ! function_exists( 'bif_assets' ) ) {
	/**
	 * Register front-end styles and scripts.
	 */
	function bif_assets() {
		wp_register_style( 'bloom-intake', plugin_dir_url( __FILE__ ) . 'bloom-intake.css', array(), BLOOM_INTAKE_VERSION );
		wp_register_script( 'bloom-intake', plugin_dir_url( __FILE__ ) . 'bloom-intake.js', array(), BLOOM_INTAKE_VERSION, true );

		wp_set_script_translations('bloom-intake', 'bloom-intake', plugin_dir_path( __FILE__ ) . 'languages');


		wp_localize_script(
			'bloom-intake',
			'bloomIntake',
			array(
				'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
				'errorMessage' => __( 'Sorry, something went wrong. Please try again.', 'bloom-intake' ),
			)
		);
	}
	add_action( 'wp_enqueue_scripts', 'bif_assets' );
}


/*
-------------------------------------------------------------------------
 * Shortcode: [bloom_intake]
 * ---------------------------------------------------------------------- */

if ( ! function_exists( 'bif_form' ) ) {
	/**
	 * Render the intake form shortcode.
	 */
	function bif_form() {
		wp_enqueue_style( 'bloom-intake' );
		wp_enqueue_script( 'bloom-intake' );
		$sent_nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
		if ( isset( $_GET['sent'] ) && wp_verify_nonce( $sent_nonce, 'bloom_intake_sent' ) ) {
			$name = isset( $_GET['name'] ) ? sanitize_text_field( wp_unslash( $_GET['name'] ) ) : '';
			?>
				<div class="bloom-success">
					<?php esc_attr_e( 'Thanks', 'bloom-intake' ); ?> <?php esc_attr_e( $name ); ?>! <?php esc_attr_e( 'We will call you soon.', 'bloom-intake' ); ?>
				</div>
			<?php
		}

		ob_start();
		?>
		<form method="post" class="bloom-form" id="bloom-intake-form">
			<?php wp_nonce_field( 'bloom_intake_submit' ); ?>
			<label><?php esc_html_e( 'Full name', 'bloom-intake' ); ?></label>
			<input type="text" name="name">

			<label><?php esc_html_e( 'Email', 'bloom-intake' ); ?></label>
			<input type="text" name="email">

			<label><?php esc_html_e( 'Phone', 'bloom-intake' ); ?></label>
			<input type="text" name="phone">

			<label><?php esc_html_e( 'Postcode', 'bloom-intake' ); ?></label>
			<input type="text" name="postcode">

			<label><?php esc_html_e( 'Funding status', 'bloom-intake' ); ?></label>
			<select name="funding_status" id="funding_status">
				<option><?php esc_html_e( 'Not yet assessed', 'bloom-intake' ); ?></option>
				<option><?php esc_html_e( 'Assessment booked', 'bloom-intake' ); ?></option>
				<option><?php esc_html_e( 'Approved', 'bloom-intake' ); ?></option>
			</select>

			<div id="bloom-funding-type-field">
				<label><?php esc_html_e( 'Funding type', 'bloom-intake' ); ?></label>
				<select name="funding_type">
					<option><?php esc_html_e( 'Support at Home', 'bloom-intake' ); ?></option>
					<option><?php esc_html_e( 'Private', 'bloom-intake' ); ?></option>
					<option><?php esc_html_e( 'Other', 'bloom-intake' ); ?></option>
				</select>
			</div>

			<label><?php esc_html_e( 'Best time to call', 'bloom-intake' ); ?></label>
			<select name="call_time">
				<option><?php esc_html_e( 'Morning', 'bloom-intake' ); ?></option>
				<option><?php esc_html_e( 'Afternoon', 'bloom-intake' ); ?></option>
			</select>

			<input type="checkbox" name="consent"> <?php esc_html_e( 'I agree to be contacted', 'bloom-intake' ); ?>

			<input type="submit" name="bloom_submit" value="<?php esc_html_e( 'Send', 'bloom-intake' ); ?>">
		</form>
		<div class="bloom-message" id="bloom-form-message" role="status" aria-live="polite"></div>
		<?php
		return ob_get_clean();
	}
	add_shortcode( 'bloom_intake', 'bif_form' );
}


/*
-------------------------------------------------------------------------
 * Handle submission
 * ---------------------------------------------------------------------- */

if ( ! function_exists( 'bif_get_enquiry_data' ) ) {
	// phpcs:disable
	/**
	 * Collect and sanitize submitted enquiry data.
	 */
	function bif_get_enquiry_data() {
		return array(
			'name'           => isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '',
			'email'          => isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '',
			'phone'          => isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '',
			'postcode'       => isset( $_POST['postcode'] ) ? sanitize_text_field( wp_unslash( $_POST['postcode'] ) ) : '',
			'funding_status' => isset( $_POST['funding_status'] ) ? sanitize_text_field( wp_unslash( $_POST['funding_status'] ) ) : '',
			'funding_type'   => ( isset( $_POST['funding_status'] ) &&
									'Approved' === sanitize_text_field( wp_unslash( $_POST['funding_status'] ) ) &&
									isset( $_POST['funding_type'] ) ) ?
									sanitize_text_field( wp_unslash( $_POST['funding_type'] ) ) :
									'',
			'call_time'      => isset( $_POST['call_time'] ) ? sanitize_text_field( wp_unslash( $_POST['call_time'] ) ) : '',
			'crm_synced'     => 0,
		);
	}
	// phpcs:enable
}

if ( ! function_exists( 'bif_insert_enquiry' ) ) {
	/**
	 * Insert an enquiry, schedule CRM sync and notify the team.
	 *
	 * @param array $data Sanitized enquiry data.
	 * @return int Inserted enquiry ID, or 0 on failure.
	 */
	function bif_insert_enquiry( $data ) {
		global $wpdb;

		$table = $wpdb->prefix . 'bloom_enquiries';

		$inserted = $wpdb->insert( $table, $data );
		if ( ! $inserted ) {
			return 0;
		}

		$enquiry_id = (int) $wpdb->insert_id;

		// Sync to HubSpot
		wp_schedule_single_event( time() + MINUTE_IN_SECONDS, 'bloom_crm_sync_single', array( $enquiry_id ) );

		// Notify the team (best effort)
		wp_mail( BLOOM_NOTIFY_EMAIL, 'New enquiry', 'New enquiry from ' . $data['name'] );

		return $enquiry_id;
	}
}

if ( ! function_exists( 'bif_handle_form' ) ) {
	/**
	 * Handle non-AJAX form submissions.
	 */
	function bif_handle_form() {
		if ( ! isset( $_POST['bloom_submit'] ) ) {
			return;
		}

		if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'bloom_intake_submit' ) ) {
			return;
		}

		$data = bif_get_enquiry_data();

		$enquiry_id = bif_insert_enquiry( $data );
		if ( ! $enquiry_id ) {
			return;
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'sent'     => 1,
					'name'     => $data['name'],
					'_wpnonce' => wp_create_nonce( 'bloom_intake_sent' ),
				),
				esc_url_raw( wp_get_referer() )
			)
		);
		exit;
	}
}
add_action( 'init', 'bif_handle_form' );


/*
-------------------------------------------------------------------------
 * AJAX submission
 * ---------------------------------------------------------------------- */

if ( ! function_exists( 'bif_ajax_handler' ) ) {
	/**
	 * Handle AJAX form submissions.
	 */
	function bif_ajax_handler() {
		if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'bloom_intake_submit' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Your session has expired. Please reload the page and try again.', 'bloom-intake' ) ),
				403
			);
		}

		$data = bif_get_enquiry_data();

		if ( '' === $data['name'] || '' === $data['email'] ) {
			wp_send_json_error( array( 'message' => __( 'Please provide your name and a valid email address.', 'bloom-intake' ) ) );
		}

		$enquiry_id = bif_insert_enquiry( $data );

		if ( ! $enquiry_id ) {
			wp_send_json_error( array( 'message' => __( 'Sorry, we could not save your enquiry. Please try again.', 'bloom-intake' ) ) );
		}

		wp_send_json_success(
			array(
				'message' => sprintf(
					/* translators: %s: customer name */
					__( 'Thanks %s! We will call you soon.', 'bloom-intake' ),
					$data['name']
				),
			)
		);
	}
}
add_action( 'wp_ajax_bloom_intake_submit', 'bif_ajax_handler' );
add_action( 'wp_ajax_nopriv_bloom_intake_submit', 'bif_ajax_handler' );


/*
-------------------------------------------------------------------------
 * HubSpot sync (async via WP-Cron)
 * ---------------------------------------------------------------------- */

if ( ! function_exists( 'bif_schedule_cron' ) ) {
	/**
	 * Schedule the recurring CRM retry cron.
	 */
	function bif_schedule_cron() {
		if ( ! wp_next_scheduled( 'bloom_crm_retry_cron' ) ) {
			wp_schedule_event( time(), 'hourly', 'bloom_crm_retry_cron' );
		}
	}
	add_action( 'plugins_loaded', 'bif_schedule_cron' );
}

if ( ! function_exists( 'bif_sync_enquiry_to_hubspot' ) ) {
	/**
	 * Sync a single enquiry to HubSpot.
	 *
	 * @param int $enquiry_id Enquiry ID.
	 */
	function bif_sync_enquiry_to_hubspot( $enquiry_id ) {
		global $wpdb, $hubspot_token;
		$table = $wpdb->prefix . 'bloom_enquiries';

		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d AND crm_synced = 0', $table, $enquiry_id ) );

		if ( ! $row ) {
			return;
		}

		$response = wp_remote_post(
			'https://api.hubapi.com/crm/v3/objects/contacts',
			array(
				'timeout' => 30,
				'headers' => array(
					'Authorization' => 'Bearer ' . $hubspot_token,
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode(
					array(
						'properties' => array(
							'email'     => $row->email,
							'firstname' => $row->name,
							'phone'     => $row->phone,
						),
					)
				),
			)
		);

		if ( 201 === wp_remote_retrieve_response_code( $response ) ) {
			$wpdb->update( $table, array( 'crm_synced' => 1 ), array( 'id' => $enquiry_id ) );
		} else {
			// Sync failed
			error_log( 'Bloom Intake: HubSpot sync failed for enquiry #' . $enquiry_id . ' — ' . wp_remote_retrieve_body( $response ) ); // phpcs:ignore -- We want to log this for debugging purposes
		}
	}
	add_action( 'bloom_crm_sync_single', 'bif_sync_enquiry_to_hubspot', 10, 1 );
}

if ( ! function_exists( 'bif_retry_pending_sync' ) ) {
	/**
	 * Retry syncing unsynced enquiries to HubSpot.
	 */
	function bif_retry_pending_sync() {
		global $wpdb;
		$table = $wpdb->prefix . 'bloom_enquiries';

		$ids = $wpdb->get_col( $wpdb->prepare( 'SELECT id FROM %i WHERE crm_synced = 0 ORDER BY id ASC LIMIT 50', $table ) );

		foreach ( $ids as $id ) {
			bif_sync_enquiry_to_hubspot( (int) $id );
		}
	}
	add_action( 'bloom_crm_retry_cron', 'bif_retry_pending_sync' );
}


/*
-------------------------------------------------------------------------
 * Admin page: list enquiries
 * ---------------------------------------------------------------------- */

if ( ! function_exists( 'bif_admin_menu' ) ) {
	/**
	 * Register the admin menu pages.
	 */
	function bif_admin_menu() {
		add_menu_page( __( 'Enquiries', 'bloom-intake' ), __( 'Enquiries', 'bloom-intake' ), 'read', 'bloom-enquiries', 'bif_admin_page' );
		add_submenu_page( 'bloom-enquiries', __( 'Settings', 'bloom-intake' ), __( 'Settings', 'bloom-intake' ), 'manage_options', 'bloom-settings', 'bif_settings_page' );
	}
	add_action( 'admin_menu', 'bif_admin_menu' );
}

if ( ! function_exists( 'bif_settings_page' ) ) {
	/**
	 * Render the plugin settings page.
	 */
	function bif_settings_page() {
		if ( isset( $_POST['bloom_settings_submit'] ) ) {
			check_admin_referer( 'bloom_settings_save' );

			$bif_hubspot_token = isset( $_POST['bif_hubspot_token'] ) ? sanitize_text_field( wp_unslash( $_POST['bif_hubspot_token'] ) ) : '';
			$bif_notify_email  = isset( $_POST['bif_notify_email'] ) ? sanitize_email( wp_unslash( $_POST['bif_notify_email'] ) ) : '';

			if ( ! empty( $bif_hubspot_token ) ) {
				update_option( 'bif_hubspot_token', $bif_hubspot_token );
			}
			if ( ! empty( $bif_notify_email ) ) {
				update_option( 'bif_notify_email', $bif_notify_email );
			}

			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved.', 'bloom-intake' ) . '</p></div>';
		}
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'Bloom Intake Settings', 'bloom-intake' ); ?></h1>
			<form method="post">
				<?php wp_nonce_field( 'bloom_settings_save' ); ?>
				<table class="form-table">
					<tr>
						<th scope="row"><label for="bif_hubspot_token"><?php echo esc_html__( 'HubSpot token', 'bloom-intake' ); ?></label></th>
						<td><input type="password" id="bif_hubspot_token" name="bif_hubspot_token" class="regular-text" value="<?php echo esc_attr( get_option( 'bif_hubspot_token' ) ); ?>"></td>
					</tr>
					<tr>
						<th scope="row"><label for="bif_notify_email"><?php echo esc_html__( 'Notification email', 'bloom-intake' ); ?></label></th>
						<td><input type="email" id="bif_notify_email" name="bif_notify_email" class="regular-text" value="<?php echo esc_attr( get_option( 'bif_notify_email' ) ); ?>"></td>
					</tr>
				</table>
				<?php submit_button( esc_html__( 'Save Settings', 'bloom-intake' ), 'primary', 'bloom_settings_submit' ); ?>
			</form>
		</div>
		<?php
	}
}

if ( ! function_exists( 'bif_admin_page' ) ) {
	/**
	 * Render the enquiries list page.
	 */
	function bif_admin_page() {
		global $wpdb;
		$table = $wpdb->prefix . 'bloom_enquiries';

		$search       = '';
		$search_nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
		if ( isset( $_GET['s'] ) && wp_verify_nonce( $search_nonce, 'bloom_enquiries_search' ) ) {
			$search = sanitize_text_field( wp_unslash( $_GET['s'] ) );
		}
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE name LIKE %s ORDER BY id DESC', $table, '%' . $wpdb->esc_like( $search ) . '%' ) );

		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'Enquiries', 'bloom-intake' ); ?></h1>
			<form method="get">
				<?php wp_nonce_field( 'bloom_enquiries_search' ); ?>
				<input type="hidden" name="page" value="bloom-enquiries">
				<input name="s" value="<?php echo esc_attr( $search ); ?>">
				<button><?php echo esc_html__( 'Search', 'bloom-intake' ); ?></button>
			</form>
			<a href="<?php echo esc_url( wp_nonce_url( home_url( '?bloom_export=1' ), 'bloom_export_csv' ) ); ?>"><?php echo esc_html__( 'Export CSV', 'bloom-intake' ); ?></a>
			<table class="widefat">
				<tr>
					<th><?php echo esc_html__( 'Name', 'bloom-intake' ); ?></th>
					<th><?php echo esc_html__( 'Email', 'bloom-intake' ); ?></th>
					<th><?php echo esc_html__( 'Phone', 'bloom-intake' ); ?></th>
					<th><?php echo esc_html__( 'Funding', 'bloom-intake' ); ?></th>
					<th><?php echo esc_html__( 'Date', 'bloom-intake' ); ?></th>
				</tr>
				<?php foreach ( $rows as $row ) : ?>
					<tr>
						<td><?php echo esc_html( $row->name ); ?></td>
						<td><?php echo esc_html( $row->email ); ?></td>
						<td><?php echo esc_html( $row->phone ); ?></td>
						<td><?php echo esc_html( $row->funding_status . ' / ' . $row->funding_type ); ?></td>
						<td><?php echo esc_html( $row->created_at ); ?></td>
					</tr>
				<?php endforeach; ?>
			</table>
		</div>
		<?php
	}
}


/*
-------------------------------------------------------------------------
 * CSV export
 * ---------------------------------------------------------------------- */

if ( ! function_exists( 'bif_export' ) ) {
	/**
	 * Export enquiries as CSV.
	 */
	function bif_export() {
		if ( ! isset( $_GET['bloom_export'] ) ) {
			return;
		}

		check_admin_referer( 'bloom_export_csv' );

		global $wpdb;
		$rows = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}bloom_enquiries", ARRAY_A );

		header( 'Content-Type: text/csv' );
		header( 'Content-Disposition: attachment; filename=enquiries.csv' );
		$out = fopen( 'php://output', 'w' );
		foreach ( $rows as $row ) {
			fputcsv( $out, $row );
		}
		exit;
	}
	add_action( 'init', 'bif_export' );
}
