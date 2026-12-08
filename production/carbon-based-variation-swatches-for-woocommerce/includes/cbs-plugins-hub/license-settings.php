<?php
/**
 * Customer licence activation and updates panel (bundled hub).
 *
 * Paid feature plugins register via cbshub_plugins_hub_register_license_settings_panel().
 * The Licensing shop plugin (keys, GitHub, MAD) stays independent.
 *
 * @package CBSHUB_Plugins_Hub
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Parameterized licence / updates UI for CBS paid plugins.
 *
 * Updater duck type (do not change):
 * - activate_license( string $key ): true|WP_Error
 * - deactivate_license( string $key ): true|WP_Error
 * - get_update_state( bool $force ): array
 */
final class CBSHUB_Plugins_Hub_License_Settings {

	private object $updater;

	private string $license_option;

	private string $plugin_file;

	private string $text_domain;

	private string $capability;

	private string $hook_contains;

	private string $render_action;

	private string $notice_action;

	private string $ajax_action;

	private string $nonce_save;

	private string $nonce_ajax;

	private string $field_prefix;

	private string $id_prefix;

	private string $notice_transient;

	/** @var array<string, string> */
	private array $redirect_args;

	private string $form_class;

	private string $panel_class;

	private string $panel_title_class;

	private bool $wrap_settings_rows;

	private string $settings_rows_class;

	/** @var callable(string):string|null */
	private $notice_class;

	/** @var callable():bool|null */
	private $is_screen;

	private string $notice_band_selector;

	private string $ajax_notice_class;

	/**
	 * @param array<string, mixed> $args Panel registration.
	 */
	public static function register( array $args ): void {
		if ( ! isset( $args['updater'] ) || ! is_object( $args['updater'] ) ) {
			return;
		}

		$panel = new self( $args );
		$panel->register_hooks();
	}

	/**
	 * Register panels queued before the hub class loaded (plugin include time).
	 */
	public static function flush_queue(): void {
		// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Shared hub registry key.
		$queued = $GLOBALS['cbshub_plugins_hub_license_panel_queue'] ?? [];
		$GLOBALS['cbshub_plugins_hub_license_panel_queue'] = [];
		// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
		if ( ! is_array( $queued ) ) {
			return;
		}
		foreach ( $queued as $args ) {
			if ( is_array( $args ) ) {
				self::register( $args );
			}
		}
	}

	/**
	 * @param array<string, mixed> $args Panel registration.
	 */
	private function __construct( array $args ) {
		$this->updater             = $args['updater'];
		$this->license_option      = (string) ( $args['license_option'] ?? '' );
		$this->plugin_file         = (string) ( $args['plugin_file'] ?? '' );
		$this->text_domain         = (string) ( $args['text_domain'] ?? 'carbon-based-variation-swatches-for-woocommerce' );
		$this->capability          = (string) ( $args['capability'] ?? 'manage_options' );
		$this->hook_contains       = (string) ( $args['hook_contains'] ?? '' );
		$this->render_action       = (string) ( $args['render_action'] ?? '' );
		$this->notice_action       = (string) ( $args['notice_action'] ?? '' );
		$this->ajax_action         = (string) ( $args['ajax_action'] ?? '' );
		$this->nonce_save          = (string) ( $args['nonce_save'] ?? '' );
		$this->nonce_ajax          = (string) ( $args['nonce_ajax'] ?? '' );
		$this->field_prefix        = (string) ( $args['field_prefix'] ?? '' );
		$this->id_prefix           = (string) ( $args['id_prefix'] ?? '' );
		$this->notice_transient    = (string) ( $args['notice_transient'] ?? '' );
		$this->form_class          = (string) ( $args['form_class'] ?? '' );
		$this->panel_class         = (string) ( $args['panel_class'] ?? 'cbs-license-settings__panel' );
		$this->panel_title_class   = (string) ( $args['panel_title_class'] ?? 'cbs-license-settings__panel-title' );
		$this->wrap_settings_rows  = ! empty( $args['wrap_settings_rows'] );
		$this->settings_rows_class = (string) ( $args['settings_rows_class'] ?? '' );
		$this->notice_band_selector = (string) ( $args['notice_band_selector'] ?? '.cbs-admin-plugin-notices' );
		$this->ajax_notice_class    = (string) ( $args['ajax_notice_class'] ?? 'cbs-license-ajax-notice' );

		$redirect = $args['redirect_args'] ?? [];
		$this->redirect_args = [];
		if ( is_array( $redirect ) ) {
			foreach ( $redirect as $key => $value ) {
				$this->redirect_args[ (string) $key ] = (string) $value;
			}
		}

		$this->notice_class = isset( $args['notice_class'] ) && is_callable( $args['notice_class'] )
			? $args['notice_class']
			: null;
		$this->is_screen = isset( $args['is_screen'] ) && is_callable( $args['is_screen'] )
			? $args['is_screen']
			: null;

		if ( $this->text_domain === '' ) {
			$this->text_domain = 'carbon-based-variation-swatches-for-woocommerce';
		}
		if ( $this->capability === '' ) {
			$this->capability = 'manage_options';
		}
		if ( $this->panel_class === '' ) {
			$this->panel_class = 'cbs-license-settings__panel';
		}
		if ( $this->panel_title_class === '' ) {
			$this->panel_title_class = 'cbs-license-settings__panel-title';
		}
		if ( $this->notice_band_selector === '' ) {
			$this->notice_band_selector = '.cbs-admin-plugin-notices';
		}
		if ( $this->ajax_notice_class === '' ) {
			$this->ajax_notice_class = 'cbs-license-ajax-notice';
		}
	}

	private function register_hooks(): void {
		add_action( 'admin_init', [ $this, 'handle_license_form' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_assets' ] );
		if ( $this->render_action !== '' ) {
			add_action( $this->render_action, [ $this, 'render_tab_panel' ] );
		}
		if ( $this->notice_action !== '' ) {
			add_action( $this->notice_action, [ $this, 'render_notice_in_band' ] );
		}
		if ( $this->ajax_action !== '' ) {
			add_action( 'wp_ajax_' . $this->ajax_action, [ $this, 'ajax_check_updates' ] );
		}
	}

	/**
	 * @param string $hook Admin page hook suffix.
	 */
	public function enqueue_assets( string $hook ): void {
		if ( $this->hook_contains === '' || false === strpos( $hook, $this->hook_contains ) ) {
			return;
		}

		$css_url = CBSHUB_Plugins_Hub::hub_asset_url( 'assets/admin/license-settings.css' );
		$js_url  = CBSHUB_Plugins_Hub::hub_asset_url( 'assets/admin/license-settings.js' );
		if ( $css_url === '' || $js_url === '' ) {
			return;
		}

		$handle = 'cbshub-plugins-hub-license-settings';

		wp_enqueue_style(
			$handle,
			$css_url,
			[],
			CBSHUB_Plugins_Hub::hub_asset_cache_ver( 'assets/admin/license-settings.css' )
		);

		$script_deps = [ 'jquery' ];
		if ( current_user_can( 'update_plugins' ) ) {
			wp_enqueue_script( 'updates' );
			$script_deps[] = 'updates';
		}

		wp_enqueue_script(
			$handle,
			$js_url,
			$script_deps,
			CBSHUB_Plugins_Hub::hub_asset_cache_ver( 'assets/admin/license-settings.js' ),
			true
		);

		$plugin_basename = plugin_basename( $this->plugin_file );

		wp_localize_script(
			$handle,
			'cbshubLicenseSettings',
			[
				'ajaxUrl'               => admin_url( 'admin-ajax.php' ),
				'ajaxAction'            => $this->ajax_action,
				'nonce'                 => wp_create_nonce( $this->nonce_ajax ),
				'pluginFile'            => $plugin_basename,
				'pluginSlug'            => dirname( $plugin_basename ),
				'idPrefix'              => $this->id_prefix,
				'noticeBandSelector'    => $this->notice_band_selector,
				'ajaxNoticeClass'       => $this->ajax_notice_class,
				'canUpdatePlugins'      => current_user_can( 'update_plugins' ),
				'dismissLabel'          => __( 'Dismiss this notice.', 'carbon-based-variation-swatches-for-woocommerce' ),
				'checkFailedLabel'      => __( 'Update check failed.', 'carbon-based-variation-swatches-for-woocommerce' ),
				'updatingLabel'         => __( 'Updating…', 'carbon-based-variation-swatches-for-woocommerce' ),
				'updatedLabel'          => __( 'Updated!', 'carbon-based-variation-swatches-for-woocommerce' ),
				'updateFailedLabel'     => __( 'Update failed.', 'carbon-based-variation-swatches-for-woocommerce' ),
				'updateInProgressLabel' => __( 'Another update is already in progress. Please wait and try again.', 'carbon-based-variation-swatches-for-woocommerce' ),
				'updateTimeoutLabel'    => __( 'Update timed out. The server may be unable to download the release from the shop - check Plugins > Installed Plugins or try again.', 'carbon-based-variation-swatches-for-woocommerce' ),
				'renewLabel'            => __( 'Renew licence', 'carbon-based-variation-swatches-for-woocommerce' ),
				'updateTimeoutMs'       => 120000,
			]
		);
	}

	public function handle_license_form(): void {
		if ( ! current_user_can( $this->capability ) ) {
			return;
		}

		$action_key = $this->field_prefix . '_license_action';
		$key_field  = $this->field_prefix . '_license_key';

		if ( empty( $_POST[ $action_key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			return;
		}

		check_admin_referer( $this->nonce_save );

		$action = sanitize_key( wp_unslash( (string) $_POST[ $action_key ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( 'deactivate' === $action ) {
			$license = trim( (string) get_option( $this->license_option, '' ) );
			if ( '' === $license ) {
				$this->set_notice( 'missing', __( 'No licence key stored on this site.', 'carbon-based-variation-swatches-for-woocommerce' ), 'error' );
				$this->redirect_after_save();
				return;
			}

			$result = $this->updater->deactivate_license( $license );
			if ( is_wp_error( $result ) ) {
				$this->set_notice( 'failed', $result->get_error_message(), 'error' );
				$this->redirect_after_save();
				return;
			}

			$this->set_notice( 'deactivated', __( 'Licence removed from this site.', 'carbon-based-variation-swatches-for-woocommerce' ), 'success' );
			$this->redirect_after_save();
			return;
		}

		$license_key = isset( $_POST[ $key_field ] ) // phpcs:ignore WordPress.Security.NonceVerification.Missing
			? sanitize_text_field( wp_unslash( (string) $_POST[ $key_field ] ) ) // phpcs:ignore WordPress.Security.NonceVerification.Missing
			: '';

		if ( '' === $license_key ) {
			$this->set_notice( 'missing', __( 'Enter a licence key.', 'carbon-based-variation-swatches-for-woocommerce' ), 'error' );
			$this->redirect_after_save();
			return;
		}

		$result = $this->updater->activate_license( $license_key );
		if ( is_wp_error( $result ) ) {
			$this->set_notice( 'failed', $result->get_error_message(), 'error' );
			$this->redirect_after_save();
			return;
		}

		$this->set_notice( 'activated', __( 'Licence activated.', 'carbon-based-variation-swatches-for-woocommerce' ), 'success' );
		$this->redirect_after_save();
	}

	public function ajax_check_updates(): void {
		check_ajax_referer( $this->nonce_ajax, 'nonce' );


		if ( ! current_user_can( $this->capability ) ) {
			wp_send_json_error(
				[ 'message' => __( 'Unauthorized.', 'carbon-based-variation-swatches-for-woocommerce' ) ],
				403
			);
		}

		$payload = $this->build_update_payload( $this->updater->get_update_state( true ) );

		if ( ! $payload['canCheck'] ) {
			wp_send_json_error(
				[
					'message' => __( 'Activate a licence before checking for updates.', 'carbon-based-variation-swatches-for-woocommerce' ),
					'type'    => 'error',
				]
			);
		}

		wp_send_json_success( $payload );
	}

	/**
	 * @param array<string, mixed> $state Update state from the plugin updater client.
	 * @return array<string, mixed>
	 */
	private function build_update_payload( array $state ): array {

		if ( empty( $state['can_check'] ) ) {
			return [
				'canCheck'      => false,
				'installed'     => $state['installed'] ?? '',
				'latest'        => null,
				'available'     => false,
				'type'          => 'error',
				'message'       => __( 'Activate a licence before checking for updates.', 'carbon-based-variation-swatches-for-woocommerce' ),
				'licenseStatus' => 'not_activated',
				'licenseLabel'  => __( 'Not activated', 'carbon-based-variation-swatches-for-woocommerce' ),
				'renewUrl'      => '',
			];
		}

		$license_status = (string) ( $state['license_status'] ?? 'active' );
		$renew_url      = (string) ( $state['renew_url'] ?? '' );

		if ( 'revoked' === $license_status ) {
			return [
				'canCheck'            => true,
				'installed'           => $state['installed'] ?? '',
				'latest'              => null,
				'available'           => false,
				'canUpdatePlugins'    => current_user_can( 'update_plugins' ),
				'type'                => 'error',
				'message'             => __( 'This licence has been revoked. Contact support if you believe this is an error.', 'carbon-based-variation-swatches-for-woocommerce' ),
				'noPermissionMessage' => '',
				'upgradeLabel'        => '',
				'licenseStatus'       => 'revoked',
				'licenseLabel'        => (string) ( $state['license_label'] ?? __( 'Revoked', 'carbon-based-variation-swatches-for-woocommerce' ) ), 
				'renewUrl'            => '',
			];
		}

		if ( 'expired' === $license_status ) {
			return [
				'canCheck'            => true,
				'installed'           => $state['installed'] ?? '',
				'latest'              => null,
				'available'           => false,
				'canUpdatePlugins'    => current_user_can( 'update_plugins' ),
				'type'                => 'warning',
				'message'             => __( 'This licence has expired. Renew to receive updates.', 'carbon-based-variation-swatches-for-woocommerce' ),
				'noPermissionMessage' => '',
				'upgradeLabel'        => '',
				'licenseStatus'       => 'expired',
				'licenseLabel'        => (string) ( $state['license_label'] ?? __( 'Expired', 'carbon-based-variation-swatches-for-woocommerce' ) ), 
				'renewUrl'            => $renew_url,
			];
		}

		if ( 'invalid' === $license_status ) {
			return [
				'canCheck'            => true,
				'installed'           => $state['installed'] ?? '',
				'latest'              => null,
				'available'           => false,
				'canUpdatePlugins'    => current_user_can( 'update_plugins' ),
				'type'                => 'error',
				'message'             => __( 'This licence key is not valid for this product.', 'carbon-based-variation-swatches-for-woocommerce' ),
				'noPermissionMessage' => '',
				'upgradeLabel'        => '',
				'licenseStatus'       => 'invalid',
				'licenseLabel'        => (string) ( $state['license_label'] ?? __( 'Invalid', 'carbon-based-variation-swatches-for-woocommerce' ) ), 
				'renewUrl'            => '',
			];
		}

		$message = __( 'You are running the latest version.', 'carbon-based-variation-swatches-for-woocommerce' );
		$type    = 'success';

		if ( ! empty( $state['available'] ) && null !== ( $state['latest'] ?? null ) ) {
			$message = sprintf(
				/* translators: %s: latest plugin version */
				__( 'Update available: version %s.', 'carbon-based-variation-swatches-for-woocommerce' ), 
				(string) $state['latest']
			);
		}

		$payload = [
			'canCheck'            => true,
			'installed'           => $state['installed'] ?? '',
			'latest'              => $state['latest'] ?? null,
			'available'           => ! empty( $state['available'] ),
			'canUpdatePlugins'    => current_user_can( 'update_plugins' ),
			'type'                => $type,
			'message'             => $message,
			'noPermissionMessage' => '',
			'upgradeLabel'        => '',
			'licenseStatus'       => $license_status,
			'licenseLabel'        => (string) ( $state['license_label'] ?? __( 'Active', 'carbon-based-variation-swatches-for-woocommerce' ) ), 
			'renewUrl'            => '',
		];

		if ( ! empty( $state['available'] ) && null !== ( $state['latest'] ?? null ) && ! current_user_can( 'update_plugins' ) ) {
			$payload['noPermissionMessage'] = __( 'An update is available. Ask a site administrator to install it.', 'carbon-based-variation-swatches-for-woocommerce' );
		}

		if ( ! empty( $state['available'] ) && null !== ( $state['latest'] ?? null ) && current_user_can( 'update_plugins' ) ) {
			$payload['upgradeLabel'] = sprintf(
				/* translators: %s: latest plugin version */
				__( 'Update to version %s', 'carbon-based-variation-swatches-for-woocommerce' ), 
				(string) $state['latest']
			);
		}

		return $payload;
	}

	public function render_tab_panel(): void {
		if ( ! current_user_can( $this->capability ) ) {
			return;
		}

		$license        = trim( (string) get_option( $this->license_option, '' ) );
		$is_active      = '' !== $license;
		$update_state   = $this->updater->get_update_state( false );
		$license_status = (string) ( $update_state['license_status'] ?? 'not_activated' );
		$license_label  = (string) ( $update_state['license_label'] ?? '' );
		$renew_url      = (string) ( $update_state['renew_url'] ?? '' );
		$form_url       = add_query_arg( $this->redirect_args, admin_url( 'admin.php' ) );
		$form_classes   = trim( 'cbs-license-settings ' . $this->form_class );
		$key_id         = $this->field_prefix . '_license_key';
		$action_name    = $this->field_prefix . '_license_action';
		$rows_class     = trim( 'cbs-license-settings__rows ' . $this->settings_rows_class );
		?>
		<form method="post" action="<?php echo esc_url( $form_url ); ?>" class="<?php echo esc_attr( $form_classes ); ?>">
			<?php wp_nonce_field( $this->nonce_save ); ?>

			<div class="<?php echo esc_attr( $this->panel_class ); ?>">
				<h3 class="<?php echo esc_attr( $this->panel_title_class ); ?>"><?php echo esc_html( __( 'Licence activation', 'carbon-based-variation-swatches-for-woocommerce' ) ); ?></h3>
				<?php if ( ! $is_active ) : ?>
				<p class="description">
					<?php echo esc_html( __( 'Your licence key is in your order email or My Account > Licences on carbonbasedstudio.com.', 'carbon-based-variation-swatches-for-woocommerce' ) ); ?>
				</p>
				<?php endif; ?>

				<?php if ( $this->wrap_settings_rows ) : ?>
				<div class="<?php echo esc_attr( $rows_class ); ?>">
				<?php endif; ?>
				<table class="form-table cbs-license-settings__form-table" role="presentation">
					<?php if ( $is_active ) : ?>
					<tr>
						<th scope="row"><?php echo esc_html( __( 'Licence status', 'carbon-based-variation-swatches-for-woocommerce' ) ); ?></th>
						<td>
							<span
								id="<?php echo esc_attr( $this->id_prefix . '-license-status-label' ); ?>"
								class="cbs-license-settings__status-text cbs-license-settings__status-text--<?php echo esc_attr( $license_status ); ?>"
							><?php echo esc_html( $license_label ); ?></span>
							<?php if ( 'expired' === $license_status && '' !== $renew_url ) : ?>
								<p class="cbs-license-settings__renew" id="<?php echo esc_attr( $this->id_prefix . '-license-renew-row' ); ?>">
									<a
										href="<?php echo esc_url( $renew_url ); ?>"
										class="button button-secondary"
										target="_blank"
										rel="noopener noreferrer"
									><?php echo esc_html( __( 'Renew licence', 'carbon-based-variation-swatches-for-woocommerce' ) ); ?></a>
								</p>
							<?php endif; ?>
						</td>
					</tr>
					<?php endif; ?>
					<tr>
						<th scope="row">
							<label for="<?php echo esc_attr( $key_id ); ?>"><?php echo esc_html( __( 'Licence key', 'carbon-based-variation-swatches-for-woocommerce' ) ); ?></label>
						</th>
						<td>
							<input
								type="text"
								class="regular-text code"
								id="<?php echo esc_attr( $key_id ); ?>"
								name="<?php echo esc_attr( $key_id ); ?>"
								value="<?php echo esc_attr( $license ); ?>"
								autocomplete="off"
								spellcheck="false"
							/>
						</td>
					</tr>
				</table>
				<?php if ( $this->wrap_settings_rows ) : ?>
				</div>
				<?php endif; ?>

				<p class="cbs-license-settings__actions cbs-license-settings__actions--licence">
					<button type="submit" name="<?php echo esc_attr( $action_name ); ?>" value="activate" class="button button-primary">
						<?php echo esc_html( $is_active ? __( 'Save licence', 'carbon-based-variation-swatches-for-woocommerce' ) : __( 'Activate licence', 'carbon-based-variation-swatches-for-woocommerce' ) ); ?>
					</button>
					<?php if ( $is_active ) : ?>
						<button type="submit" name="<?php echo esc_attr( $action_name ); ?>" value="deactivate" class="button">
							<?php echo esc_html( __( 'Remove licence from this site', 'carbon-based-variation-swatches-for-woocommerce' ) ); ?>
						</button>
					<?php endif; ?>
				</p>
			</div>

			<div class="<?php echo esc_attr( $this->panel_class ); ?>">
				<h3 class="<?php echo esc_attr( $this->panel_title_class ); ?>"><?php echo esc_html( __( 'Updates', 'carbon-based-variation-swatches-for-woocommerce' ) ); ?></h3>
				<?php if ( ! $is_active ) : ?>
				<p class="description">
					<?php echo esc_html( __( 'Activate a licence to check for updates.', 'carbon-based-variation-swatches-for-woocommerce' ) ); ?>
				</p>
				<?php endif; ?>

				<?php if ( $this->wrap_settings_rows ) : ?>
				<div class="<?php echo esc_attr( $rows_class ); ?>">
				<?php endif; ?>
				<table class="form-table cbs-license-settings__form-table" role="presentation">
					<tr class="cbs-license-settings__version-row-wrap">
						<th scope="row"><?php echo esc_html( __( 'Installed version', 'carbon-based-variation-swatches-for-woocommerce' ) ); ?></th>
						<td>
							<span id="<?php echo esc_attr( $this->id_prefix . '-license-installed-version' ); ?>" class="cbs-license-settings__version"><?php echo esc_html( (string) ( $update_state['installed'] ?? '' ) ); ?></span>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<?php echo esc_html( __( 'Updates', 'carbon-based-variation-swatches-for-woocommerce' ) ); ?>
						</th>
						<td>
							<div class="cbs-license-settings__check-row">
								<button
									type="button"
									id="<?php echo esc_attr( $this->id_prefix . '-check-updates' ); ?>"
									class="button"
									aria-busy="false"
									<?php disabled( empty( $update_state['can_check'] ) ); ?>
								>
									<?php echo esc_html( __( 'Check for updates', 'carbon-based-variation-swatches-for-woocommerce' ) ); ?>
								</button>
								<span class="cbs-inline-spinner" id="<?php echo esc_attr( $this->id_prefix . '-check-updates-spinner' ); ?>" aria-hidden="true"></span>
							</div>
						</td>
					</tr>
				</table>
				<?php if ( $this->wrap_settings_rows ) : ?>
				</div>
				<?php endif; ?>

				<div id="<?php echo esc_attr( $this->id_prefix . '-license-update-actions' ); ?>" class="cbs-license-settings__actions cbs-license-settings__actions--updates cbs-license-settings__update-actions">
					<?php if ( ! empty( $update_state['available'] ) && null !== ( $update_state['latest'] ?? null ) && current_user_can( 'update_plugins' ) ) : ?>
						<button type="button" class="button button-primary" id="<?php echo esc_attr( $this->id_prefix . '-run-plugin-update' ); ?>">
							<?php
							printf(
								/* translators: %s: latest plugin version */
								esc_html( __( 'Update to version %s', 'carbon-based-variation-swatches-for-woocommerce' ) ), 
								esc_html( (string) $update_state['latest'] )
							);
							?>
						</button>
					<?php elseif ( ! empty( $update_state['available'] ) && null !== ( $update_state['latest'] ?? null ) && ! current_user_can( 'update_plugins' ) ) : ?>
						<p class="description"><?php echo esc_html( __( 'An update is available. Ask a site administrator to install it.', 'carbon-based-variation-swatches-for-woocommerce' ) ); ?></p>
					<?php endif; ?>
				</div>
			</div>
		</form>
		<?php
	}

	/**
	 * Notice classes for the hub plugin notice band (inline so core does not relocate to header).
	 */
	private function plugin_notice_class( string $notice_type ): string {
		if ( is_callable( $this->notice_class ) ) {
			return (string) call_user_func( $this->notice_class, $notice_type );
		}

		return 'notice ' . $notice_type . ' inline cbs-admin-plugin-notice is-dismissible';
	}

	public function render_notice_in_band(): void {
		if ( ! $this->is_license_settings_screen() ) {
			return;
		}

		$notice = get_transient( $this->notice_transient );
		if ( ! is_array( $notice ) || empty( $notice['message'] ) ) {
			return;
		}

		delete_transient( $this->notice_transient );

		$type   = ( isset( $notice['type'] ) && 'success' === $notice['type'] ) ? 'notice-success' : 'notice-error';
		$code   = isset( $notice['code'] ) ? sanitize_key( (string) $notice['code'] ) : 'notice';
		?>
		<div id="<?php echo esc_attr( $this->id_prefix . '-license-notice-' . $code ); ?>" class="<?php echo esc_attr( $this->plugin_notice_class( $type ) ); ?>">
			<p><strong><?php echo esc_html( (string) $notice['message'] ); ?></strong></p>
			<button type="button" class="notice-dismiss">
				<span class="screen-reader-text"><?php echo esc_html( __( 'Dismiss this notice.', 'carbon-based-variation-swatches-for-woocommerce' ) ); ?></span>
			</button>
		</div>
		<?php
	}

	private function is_license_settings_screen(): bool {
		if ( is_callable( $this->is_screen ) ) {
			return (bool) call_user_func( $this->is_screen );
		}

		if ( ! is_admin() || $this->redirect_args === [] ) {
			return false;
		}

		foreach ( $this->redirect_args as $key => $expected ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- admin screen routing only.
			$got = isset( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( (string) $_GET[ $key ] ) ) : '';
			if ( $got !== $expected ) {
				return false;
			}
		}

		return true;
	}

	private function redirect_after_save(): void {
		wp_safe_redirect( add_query_arg( $this->redirect_args, admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * @param 'error'|'success' $type Notice type.
	 */
	private function set_notice( string $code, string $message, string $type ): void {
		set_transient(
			$this->notice_transient,
			[
				'code'    => $code,
				'message' => $message,
				'type'    => $type,
			],
			30
		);
	}
}
