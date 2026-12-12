<?php
/**
 * Dashboard for visitors: log in or sign up.
 *
 * Override: yourtheme/ta3lim/dashboard-login.php
 *
 * @package Ta3lim
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="ta3lim ta3lim-login">
	<div class="ta3lim-card">
		<h2><?php esc_html_e( 'Log in to your learning space', 'ta3lim' ); ?></h2>
		<?php
		wp_login_form(
			array(
				'redirect' => ta3lim_dashboard_url(),
			)
		);
		?>
		<p>
			<a href="<?php echo esc_url( wp_lostpassword_url( ta3lim_dashboard_url() ) ); ?>"><?php esc_html_e( 'Forgot your password?', 'ta3lim' ); ?></a>
			<?php if ( get_option( 'users_can_register' ) ) : ?>
				· <a href="<?php echo esc_url( wp_registration_url() ); ?>"><?php esc_html_e( 'Create an account', 'ta3lim' ); ?></a>
			<?php endif; ?>
		</p>
	</div>
</div>
