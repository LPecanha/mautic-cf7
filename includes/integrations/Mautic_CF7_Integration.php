<?php

if ( ! defined( 'ABSPATH' ) ) exit;


/**
 * Mautic_CF7_Integration
 *
 * Camada que conecta o Contact Form 7 ao Mautic:
 *
 *   - register_settings_section() ➜ painel "Mautic" no editor do CF7
 *     (filtro wpcf7_editor_panels) + persistência via wpcf7_save_contact_form.
 *
 *   - run( $contact_form, $abort, $submission ) ➜ disparado pela ação
 *     wpcf7_before_send_mail; lê os campos enviados via WPCF7_Submission
 *     e replica para o endpoint /form/submit do Mautic.
 */
class Mautic_CF7_Integration {

	const META_URL     = '_mautic_cf7_url';
	const META_FORM_ID = '_mautic_cf7_form_id';


	public function __construct() {
		add_filter( 'wpcf7_editor_panels',       [ $this, 'register_settings_section' ] );
		add_action( 'wpcf7_save_contact_form',   [ $this, 'save_settings' ] );
		add_action( 'wpcf7_before_send_mail',    [ $this, 'run' ], 10, 3 );
	}


	/**
	 * Adiciona o painel "Mautic" na aba de edição do formulário CF7.
	 *
	 * Equivale a register_settings_section() do plugin original.
	 */
	public function register_settings_section( $panels ) {
		$panels['mautic-panel'] = [
			'title'    => __( 'Mautic', 'mautic-cf7' ),
			'callback' => [ $this, 'render_settings_panel' ],
		];
		return $panels;
	}


	/**
	 * Render do conteúdo do painel "Mautic".
	 */
	public function render_settings_panel( $contact_form ) {
		$post_id        = $contact_form->id();
		$mautic_url     = get_post_meta( $post_id, self::META_URL, true );
		$mautic_form_id = get_post_meta( $post_id, self::META_FORM_ID, true );

		wp_nonce_field( 'mautic_cf7_save_settings', 'mautic_cf7_nonce' );
		?>
		<h2><?php esc_html_e( 'Integração com Mautic', 'mautic-cf7' ); ?></h2>

		<fieldset>
			<legend>
				<?php esc_html_e( 'Configure a integração deste formulário com o Mautic.', 'mautic-cf7' ); ?>
			</legend>

			<table class="form-table" role="presentation">
				<tbody>
					<tr>
						<th scope="row">
							<label for="mautic_cf7_url">
								<?php esc_html_e( 'Mautic Form URL *', 'mautic-cf7' ); ?>
							</label>
						</th>
						<td>
							<input
								type="url"
								id="mautic_cf7_url"
								name="mautic_cf7_url"
								class="large-text"
								placeholder="http://yourmauticurl.com/"
								value="<?php echo esc_attr( $mautic_url ); ?>"
							/>
							<p class="description">
								<?php esc_html_e( 'Enter the URL where you have Mautic installed', 'mautic-cf7' ); ?>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="mautic_cf7_form_id">
								<?php esc_html_e( 'Mautic Form ID *', 'mautic-cf7' ); ?>
							</label>
						</th>
						<td>
							<input
								type="text"
								id="mautic_cf7_form_id"
								name="mautic_cf7_form_id"
								class="regular-text"
								placeholder="99"
								value="<?php echo esc_attr( $mautic_form_id ); ?>"
							/>
							<p class="description">
								<?php esc_html_e( 'Fill with your form id', 'mautic-cf7' ); ?>
							</p>
						</td>
					</tr>
				</tbody>
			</table>
		</fieldset>
		<?php
	}


	/**
	 * Salva os campos do painel "Mautic" como post meta do formulário CF7.
	 */
	public function save_settings( $contact_form ) {
		if ( ! isset( $_POST['mautic_cf7_nonce'] ) ||
			 ! wp_verify_nonce( wp_unslash( $_POST['mautic_cf7_nonce'] ), 'mautic_cf7_save_settings' ) ) {
			return;
		}

		$post_id = $contact_form->id();

		$mautic_url = isset( $_POST['mautic_cf7_url'] )
			? esc_url_raw( wp_unslash( $_POST['mautic_cf7_url'] ) )
			: '';

		$mautic_form_id = isset( $_POST['mautic_cf7_form_id'] )
			? sanitize_text_field( wp_unslash( $_POST['mautic_cf7_form_id'] ) )
			: '';

		update_post_meta( $post_id, self::META_URL,     $mautic_url );
		update_post_meta( $post_id, self::META_FORM_ID, $mautic_form_id );
	}


	/**
	 * Dispara o envio dos dados do formulário ao Mautic.
	 *
	 * Equivale ao método run() do plugin original. CF7 invoca este callback
	 * via wpcf7_before_send_mail, com a assinatura ( $contact_form, &$abort, $submission ).
	 */
	public function run( $contact_form, &$abort, $submission ) {
		$post_id        = $contact_form->id();
		$mautic_url     = get_post_meta( $post_id, self::META_URL,     true );
		$mautic_form_id = get_post_meta( $post_id, self::META_FORM_ID, true );

		// Make sure that there is a Mautic url
		if ( empty( $mautic_url ) ) {
			return;
		}

		// Make sure that there is a Form ID
		if ( empty( $mautic_form_id ) ) {
			return;
		}

		if ( ! $submission instanceof WPCF7_Submission ) {
			$submission = WPCF7_Submission::get_instance();
		}

		if ( ! $submission ) {
			return;
		}

		// Get submitted Form data
		$raw_fields = $submission->get_posted_data();

		// Normalize the Form Data
		$fields = [
			'formId' => $mautic_form_id,
		];
		foreach ( $raw_fields as $id => $value ) {
			// CF7 entrega arrays para checkboxes/multi-selects e file uploads.
			if ( is_array( $value ) ) {
				$value = implode( ', ', array_map( 'strval', $value ) );
			}
			$fields[ $id ] = $value;
		}

		// UTM passthrough — mesma lógica do Elementic.
		$utm = '';

		if ( isset( $raw_fields['utm_source'] ) ) {
			$utm .= '&utm_source=' . rawurlencode( is_array( $raw_fields['utm_source'] ) ? implode( ',', $raw_fields['utm_source'] ) : $raw_fields['utm_source'] );
		}

		if ( isset( $raw_fields['utm_medium'] ) ) {
			$utm .= '&utm_medium=' . rawurlencode( is_array( $raw_fields['utm_medium'] ) ? implode( ',', $raw_fields['utm_medium'] ) : $raw_fields['utm_medium'] );
		}

		if ( isset( $raw_fields['utm_campaign'] ) ) {
			$utm .= '&utm_campaign=' . rawurlencode( is_array( $raw_fields['utm_campaign'] ) ? implode( ',', $raw_fields['utm_campaign'] ) : $raw_fields['utm_campaign'] );
		}

		if ( isset( $raw_fields['utm_content'] ) ) {
			$utm .= '&utm_content=' . rawurlencode( is_array( $raw_fields['utm_content'] ) ? implode( ',', $raw_fields['utm_content'] ) : $raw_fields['utm_content'] );
		}

		if ( isset( $raw_fields['utm_term'] ) ) {
			$utm .= '&utm_term=' . rawurlencode( is_array( $raw_fields['utm_term'] ) ? implode( ',', $raw_fields['utm_term'] ) : $raw_fields['utm_term'] );
		}

		$remote_ip = isset( $_SERVER['REMOTE_ADDR'] )
			? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) )
			: '';

		$endpoint = rtrim( $mautic_url, '/' ) . '/form/submit?formId=' . rawurlencode( $mautic_form_id ) . $utm;

		wp_remote_post( $endpoint, [
			'body'    => [ 'mauticform' => $fields ],
			'headers' => [
				'Client-Ip'       => $remote_ip,
				'X-Forwarded-For' => $remote_ip,
			],
		] );
	}
}
