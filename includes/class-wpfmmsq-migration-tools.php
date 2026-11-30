<?php
/**
 * Product Quantity for WooCommerce - Migration Tools.
 *
 * @version 5.4.9
 * @since   5.4.9
 * @package WPFMMSQ
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WPFMMSQ_Migration_Tools' ) ) :

	class WPFMMSQ_Migration_Tools {

		/**
		 * Constructor.
		 *
		 * @version 5.4.9
		 * @since   5.4.9
		 */
		public function __construct() {
			add_action( 'admin_menu', array( $this, 'add_tools_page' ) );
			add_action( 'admin_post_wpfmmsq_run_migration_tools', array( $this, 'run_migration' ) );
		}

		/**
		 * Add the migration page to the WordPress Tools menu.
		 *
		 * @version 5.4.9
		 * @since   5.4.9
		 */
		public function add_tools_page() {
			add_management_page(
				__( 'Product Quantity Migration', 'product-quantity-for-woocommerce' ),
				__( 'Product Quantity Migration', 'product-quantity-for-woocommerce' ),
				'manage_woocommerce',
				'wpfmmsq-migration',
				array( $this, 'render_page' )
			);
		}

		/**
		 * Render the migration page.
		 *
		 * @version 5.4.9
		 * @since   5.4.9
		 */
		public function render_page() {
			if ( ! current_user_can( 'manage_woocommerce' ) ) {
				wp_die( -1 );
			}

			require_once __DIR__ . '/class-wpfmmsq-migration.php';

			$version = WPFMMSQ_Migration::get_version();
			$stored  = get_option( 'wpfmmsq_migration_version', '' );
			$pending = ( $stored !== $version );
			$bg      = WPFMMSQ_Migration::get_background_process();
			$running = ( $bg->is_running() || $bg->has_items() );

			?>
			<div class="wrap">
				<h1><?php esc_html_e( 'Product Quantity Migration', 'product-quantity-for-woocommerce' ); ?></h1>

				<?php
				$notice_email = get_transient( 'wpfmmsq_migration_notice_email' );
				if ( $notice_email ) {
					delete_transient( 'wpfmmsq_migration_notice_email' );
					?>
					<div class="notice notice-info is-dismissible"><p>
						<?php
						echo esc_html( sprintf(
							/* translators: %s: email address. */
							__( 'Migration started. An email will be sent to %s when the task is done.', 'product-quantity-for-woocommerce' ),
							$notice_email
						) );
						?>
					</p></div>
					<?php
				}
				?>

				<?php if ( $running ) : ?>
					<div class="notice notice-warning inline"><p>
						<?php esc_html_e( 'Migration is currently running in the background. You can leave this page; it will continue automatically and you will receive an email when it finishes.', 'product-quantity-for-woocommerce' ); ?>
					</p></div>
				<?php elseif ( ! $pending ) : ?>
					<div class="notice notice-success inline"><p>
						<?php esc_html_e( 'No migration is necessary.', 'product-quantity-for-woocommerce' ); ?>
						<?php if ( '' !== $stored ) : ?>
							<small><?php echo esc_html( sprintf( __( 'Current migration version: %s', 'product-quantity-for-woocommerce' ), $stored ) ); ?></small>
						<?php endif; ?>
					</p></div>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="wpfmmsq_run_migration_tools">
						<input type="hidden" name="force" value="1">
						<?php wp_nonce_field( 'wpfmmsq_run_migration_tools' ); ?>
						<?php submit_button( __( 'Run migration', 'product-quantity-for-woocommerce' ) ); ?>
					</form>
				<?php else : ?>
					<div class="notice notice-warning inline"><p>
						<?php esc_html_e( 'Migration is pending. Click "Run migration" to start it. You will receive an email when it finishes.', 'product-quantity-for-woocommerce' ); ?>
					</p></div>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="wpfmmsq_run_migration_tools">
						<?php wp_nonce_field( 'wpfmmsq_run_migration_tools' ); ?>
						<?php submit_button( __( 'Run migration', 'product-quantity-for-woocommerce' ) ); ?>
					</form>
				<?php endif; ?>
			</div>
			<?php
		}

		/**
		 * Start the migration from the Tools page.
		 *
		 * @version 5.4.9
		 * @since   5.4.9
		 */
		public function run_migration() {
			if ( ! current_user_can( 'manage_woocommerce' ) ) {
				wp_die( -1 );
			}
			check_admin_referer( 'wpfmmsq_run_migration_tools' );

			require_once __DIR__ . '/class-wpfmmsq-migration.php';

			$force = ( isset( $_POST['force'] ) && '1' === $_POST['force'] );

			if ( ! $force && ! WPFMMSQ_Migration::needs_migration() ) {
				delete_option( 'wpfmmsq_migration_notify' );
			} else {
				// Request an email notification when the background migration finishes.
				update_option( 'wpfmmsq_migration_notify', 'yes' );
				WPFMMSQ_Migration::start( $force );

				$bg           = WPFMMSQ_Migration::get_background_process();
				$email_params = $bg->get_email_params();
				$to           = isset( $email_params['send_to'] ) ? $email_params['send_to'] : get_option( 'admin_email' );
				set_transient( 'wpfmmsq_migration_notice_email', $to, 60 );
			}

			wp_safe_redirect( admin_url( 'tools.php?page=wpfmmsq-migration' ) );
			exit;
		}

	}

endif;

new WPFMMSQ_Migration_Tools();
