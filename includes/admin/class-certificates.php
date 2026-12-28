<?php
/**
 * Ta3lim > Certificate: the certificate editor, with a live preview.
 *
 * @package Ta3lim
 */

namespace Ta3lim\Admin;

use Ta3lim\Certificate_Design;

defined( 'ABSPATH' ) || exit;

/**
 * Certificate editor.
 */
class Certificates {

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'admin_post_ta3lim_certificate_save', array( __CLASS__, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	/**
	 * Media library and the editor script, on this page only.
	 *
	 * @param string $hook Page.
	 */
	public static function assets( $hook ) {
		if ( false === strpos( $hook, 'ta3lim-certificate' ) ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_script( 'ta3lim-certificate', TA3LIM_URL . 'assets/js/certificate.js', array(), TA3LIM_VERSION, true );
		wp_localize_script(
			'ta3lim-certificate',
			'ta3limCertificate',
			array(
				'preview' => admin_url( 'admin-post.php' ),
				'choose'  => __( 'Choose an image', 'ta3lim' ),
				'use'     => __( 'Use this image', 'ta3lim' ),
			)
		);
	}

	/**
	 * Saves the design.
	 */
	public static function save() {
		if ( ! current_user_can( 'manage_ta3lim' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'ta3lim' ), 403 );
		}
		check_admin_referer( 'ta3lim_certificate_save', '_ta3lim_nonce' );
		$design = Certificate_Design::sanitize( isset( $_POST['design'] ) ? wp_unslash( $_POST['design'] ) : array() ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized by Certificate_Design::sanitize().
		update_option( Certificate_Design::OPTION, $design, false );
		wp_safe_redirect( admin_url( 'admin.php?page=ta3lim-certificate&ta3lim_done=saved' ) );
		exit;
	}

	/**
	 * An image field: a hidden ID, a preview, and buttons.
	 *
	 * @param string $key   Design key.
	 * @param int    $id    Attachment.
	 * @param string $label Label.
	 * @param string $help  Help text.
	 */
	private static function image_field( $key, $id, $label, $help ) {
		$src = $id ? wp_get_attachment_image_url( $id, 'thumbnail' ) : '';
		?>
		<div class="ta3lim-cert-image" data-key="<?php echo esc_attr( $key ); ?>">
			<span class="ta3lim-cert-image__label"><?php echo esc_html( $label ); ?></span>
			<img src="<?php echo esc_url( (string) $src ); ?>" alt="" <?php echo $src ? '' : 'hidden'; ?>>
			<input type="hidden" name="design[<?php echo esc_attr( $key ); ?>]" value="<?php echo (int) $id; ?>">
			<button type="button" class="button ta3lim-cert-image__pick"><?php esc_html_e( 'Choose', 'ta3lim' ); ?></button>
			<button type="button" class="button-link ta3lim-cert-image__clear" <?php echo $id ? '' : 'hidden'; ?>><?php esc_html_e( 'Remove', 'ta3lim' ); ?></button>
			<p class="description"><?php echo esc_html( $help ); ?></p>
		</div>
		<?php
	}

	/**
	 * The page.
	 */
	public static function page() {
		$d     = Certificate_Design::get();
		$texts = Certificate_Design::default_texts();
		$done  = isset( $_GET['ta3lim_done'] ) ? sanitize_key( wp_unslash( $_GET['ta3lim_done'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		?>
		<div class="wrap ta3lim-admin">
			<h1><?php esc_html_e( 'Certificate', 'ta3lim' ); ?></h1>
			<?php if ( 'saved' === $done ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Certificate saved. Every certificate, old and new, now looks like this.', 'ta3lim' ); ?></p></div>
			<?php endif; ?>
			<p class="description"><?php esc_html_e( 'One look for every certificate of the site. A course can turn its certificate off, or name another signer, in its details.', 'ta3lim' ); ?></p>

			<div class="ta3lim-cert-editor">
				<form id="ta3lim-cert-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="ta3lim_certificate_save">
					<?php echo ta3lim_nonce_field( 'ta3lim_certificate_save' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<input type="hidden" id="ta3lim-cert-preview-nonce" value="<?php echo esc_attr( wp_create_nonce( 'ta3lim_certificate_preview' ) ); ?>">

					<fieldset>
						<legend><?php esc_html_e( 'Look', 'ta3lim' ); ?></legend>
						<?php foreach ( Certificate_Design::layouts() as $key => $label ) : ?>
							<label class="ta3lim-cert-choice"><input type="radio" name="design[layout]" value="<?php echo esc_attr( $key ); ?>" <?php checked( $d['layout'], $key ); ?>> <?php echo esc_html( $label ); ?></label>
						<?php endforeach; ?>
						<p>
							<label><input type="radio" name="design[orientation]" value="landscape" <?php checked( $d['orientation'], 'landscape' ); ?>> <?php esc_html_e( 'Landscape', 'ta3lim' ); ?></label>
							<label><input type="radio" name="design[orientation]" value="portrait" <?php checked( $d['orientation'], 'portrait' ); ?>> <?php esc_html_e( 'Portrait', 'ta3lim' ); ?></label>
						</p>
						<p><label><input type="checkbox" name="design[frame]" value="1" <?php checked( $d['frame'] ); ?>> <?php esc_html_e( 'Draw a frame', 'ta3lim' ); ?></label></p>
						<p class="ta3lim-cert-colors">
							<label><input type="color" name="design[accent]" value="<?php echo esc_attr( $d['accent'] ); ?>"> <?php esc_html_e( 'Accent', 'ta3lim' ); ?></label>
							<label><input type="color" name="design[ink]" value="<?php echo esc_attr( $d['ink'] ); ?>"> <?php esc_html_e( 'Text', 'ta3lim' ); ?></label>
							<label><input type="color" name="design[paper]" value="<?php echo esc_attr( $d['paper'] ); ?>"> <?php esc_html_e( 'Paper', 'ta3lim' ); ?></label>
						</p>
						<p>
							<label for="ta3lim-cert-font"><?php esc_html_e( 'Font', 'ta3lim' ); ?></label>
							<select id="ta3lim-cert-font" name="design[font]">
								<?php foreach ( Certificate_Design::fonts() as $key => $font ) : ?>
									<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $d['font'], $key ); ?>><?php echo esc_html( $font[0] ); ?></option>
								<?php endforeach; ?>
							</select>
							<label for="ta3lim-cert-name-font"><?php esc_html_e( 'Font of the name', 'ta3lim' ); ?></label>
							<select id="ta3lim-cert-name-font" name="design[name_font]">
								<?php foreach ( Certificate_Design::fonts() as $key => $font ) : ?>
									<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $d['name_font'], $key ); ?>><?php echo esc_html( $font[0] ); ?></option>
								<?php endforeach; ?>
							</select>
						</p>
					</fieldset>

					<fieldset>
						<legend><?php esc_html_e( 'Images', 'ta3lim' ); ?></legend>
						<?php
						self::image_field( 'background', $d['background'], __( 'Background', 'ta3lim' ), __( 'Covers the whole page. Choose a light, quiet image: the text goes on top.', 'ta3lim' ) );
						self::image_field( 'logo', $d['logo'], __( 'Logo', 'ta3lim' ), __( 'Shown above the name of your organisation.', 'ta3lim' ) );
						self::image_field( 'signature', $d['signature'], __( 'Signature', 'ta3lim' ), __( 'A scan of the signature, best on a transparent background (PNG).', 'ta3lim' ) );
						?>
					</fieldset>

					<fieldset>
						<legend><?php esc_html_e( 'Texts', 'ta3lim' ); ?></legend>
						<p class="description"><?php esc_html_e( 'Leave a field empty to keep the text shown in grey. You can use {student}, {course}, {date}, {duration}, {instructor}, {org} and {code}.', 'ta3lim' ); ?></p>
						<p>
							<label for="ta3lim-cert-org"><?php esc_html_e( 'Organisation', 'ta3lim' ); ?></label>
							<input type="text" class="widefat" id="ta3lim-cert-org" name="design[org]" value="<?php echo esc_attr( $d['org'] ); ?>" placeholder="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
						</p>
						<p>
							<label for="ta3lim-cert-title"><?php esc_html_e( 'Title', 'ta3lim' ); ?></label>
							<input type="text" class="widefat" id="ta3lim-cert-title" name="design[title]" value="<?php echo esc_attr( $d['title'] ); ?>" placeholder="<?php echo esc_attr( $texts['title'] ); ?>">
						</p>
						<p>
							<label for="ta3lim-cert-intro"><?php esc_html_e( 'Before the name', 'ta3lim' ); ?></label>
							<textarea class="widefat" rows="2" id="ta3lim-cert-intro" name="design[intro]" placeholder="<?php echo esc_attr( $texts['intro'] ); ?>"><?php echo esc_textarea( $d['intro'] ); ?></textarea>
						</p>
						<p>
							<label for="ta3lim-cert-body"><?php esc_html_e( 'Before the course', 'ta3lim' ); ?></label>
							<textarea class="widefat" rows="2" id="ta3lim-cert-body" name="design[body]" placeholder="<?php echo esc_attr( $texts['body'] ); ?>"><?php echo esc_textarea( $d['body'] ); ?></textarea>
						</p>
						<p>
							<label for="ta3lim-cert-footer"><?php esc_html_e( 'Last line (optional)', 'ta3lim' ); ?></label>
							<textarea class="widefat" rows="2" id="ta3lim-cert-footer" name="design[footer]"><?php echo esc_textarea( $d['footer'] ); ?></textarea>
						</p>
						<p>
							<label for="ta3lim-cert-signer"><?php esc_html_e( 'Signed by', 'ta3lim' ); ?></label>
							<input type="text" class="widefat" id="ta3lim-cert-signer" name="design[signer]" value="<?php echo esc_attr( $d['signer'] ); ?>" placeholder="<?php esc_attr_e( 'Empty: the instructor of the course', 'ta3lim' ); ?>">
						</p>
						<p>
							<label for="ta3lim-cert-signer-title"><?php esc_html_e( 'Under the signature', 'ta3lim' ); ?></label>
							<input type="text" class="widefat" id="ta3lim-cert-signer-title" name="design[signer_title]" value="<?php echo esc_attr( $d['signer_title'] ); ?>" placeholder="<?php esc_attr_e( 'Director of studies', 'ta3lim' ); ?>">
						</p>
					</fieldset>

					<?php submit_button( __( 'Save the certificate', 'ta3lim' ) ); ?>
				</form>

				<div class="ta3lim-cert-preview">
					<p class="ta3lim-cert-preview__label"><?php esc_html_e( 'Preview with a made-up student', 'ta3lim' ); ?></p>
					<div class="ta3lim-cert-preview__box">
						<iframe id="ta3lim-cert-frame" title="<?php esc_attr_e( 'Preview of the certificate', 'ta3lim' ); ?>"></iframe>
					</div>
				</div>
			</div>
		</div>
		<?php
	}
}
