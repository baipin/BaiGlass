<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function baiglass_installation_endpoint() {
	if ( ( defined( 'BAIGLASS_WORDPRESS_ORG' ) && BAIGLASS_WORDPRESS_ORG ) || ( defined( 'BAIGLASS_DISABLE_INSTALLATION_COUNT' ) && BAIGLASS_DISABLE_INSTALLATION_COUNT ) ) {
		return '';
	}
	$url = defined( 'BAIGLASS_INSTALLATION_ENDPOINT' ) ? BAIGLASS_INSTALLATION_ENDPOINT : 'https://wpanalytics.baipon.com/api/installations';
	$parts = is_string( $url ) ? wp_parse_url( $url ) : false;
	$host = strtolower( $parts['host'] ?? '' );
	return 'https' === ( $parts['scheme'] ?? '' ) && $host && ! preg_match( '/(?:^|\.)vercel\.app$/', $host )
		&& ! isset( $parts['user'] ) && ! isset( $parts['pass'] ) && ! isset( $parts['query'] ) && ! isset( $parts['fragment'] )
		? $url : '';
}

add_action( 'admin_init', function () {
	if ( current_user_can( 'manage_options' ) && baiglass_installation_endpoint() && ! get_transient( 'baiglass_installation_check' )
		&& ! wp_next_scheduled( 'baiglass_check_installations' ) ) {
		wp_schedule_single_event( time(), 'baiglass_check_installations' );
	}
} );

add_action( 'baiglass_check_installations', function () {
	$endpoint = baiglass_installation_endpoint();
	if ( ! $endpoint ) {
		return;
	}

	set_transient( 'baiglass_installation_check', 1, HOUR_IN_SECONDS );
	$id = get_option( 'baiglass_installation_id' );
	if ( ! $id ) {
		add_option( 'baiglass_installation_id', wp_generate_uuid4(), '', false );
		$id = get_option( 'baiglass_installation_id' );
	}

	$registered = hash( 'sha256', $endpoint );
	$args = array(
		'user-agent' => 'BaiGlass installation count',
		'timeout' => 5,
		'redirection' => 0,
		'limit_response_size' => 1024,
	);
	if ( $registered !== get_option( 'baiglass_registered_installation' ) ) {
		$args['method'] = 'POST';
		$args['headers'] = array( 'Content-Type' => 'application/json' );
		$args['body'] = wp_json_encode( array( 'installation_id' => $id ) );
	}
	$response = wp_safe_remote_request( $endpoint, $args );
	$body = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( 200 !== wp_remote_retrieve_response_code( $response ) || ! is_int( $body['count'] ?? null ) || $body['count'] < 0 ) {
		wp_schedule_single_event( time() + HOUR_IN_SECONDS, 'baiglass_check_installations' );
		return;
	}

	update_option( 'baiglass_registered_installation', $registered, false );
	set_transient( 'baiglass_installation_count', $body['count'], DAY_IN_SECONDS );
	set_transient( 'baiglass_installation_check', 1, DAY_IN_SECONDS );
} );

function baiglass_directory_installation_count() {
	$count = get_transient( 'baiglass_directory_installation_count' );
	if ( false === $count ) {
		$url = add_query_arg( array(
			'action' => 'theme_information',
			'request[slug]' => 'baiglass',
			'request[fields][active_installs]' => '1',
		), 'https://api.wordpress.org/themes/info/1.2/' );
		$response = wp_safe_remote_get( $url, array(
			'user-agent' => 'BaiGlass installation count',
			'timeout' => 3,
			'redirection' => 0,
			'limit_response_size' => 256 * KB_IN_BYTES,
		) );
		$info = json_decode( wp_remote_retrieve_body( $response ), true );
		$count = 200 === wp_remote_retrieve_response_code( $response ) && is_int( $info['active_installs'] ?? null )
			? max( 0, $info['active_installs'] ) : 'unavailable';
		set_transient( 'baiglass_directory_installation_count', $count, is_int( $count ) ? DAY_IN_SECONDS : HOUR_IN_SECONDS );
	}
	return $count;
}

function baiglass_installation_count_section() {
	?>
	<h2><?php esc_html_e( 'Installation statistics', 'baiglass' ); ?></h2>
	<?php if ( defined( 'BAIGLASS_WORDPRESS_ORG' ) && BAIGLASS_WORDPRESS_ORG ) : ?>
		<p><?php esc_html_e( 'WordPress.org publishes an estimated active installation count for the theme. The theme itself sends no installation identifier to an external counting service.', 'baiglass' ); ?></p>
		<?php $active = baiglass_directory_installation_count(); ?>
		<?php if ( is_int( $active ) ) : ?>
			<p><?php esc_html_e( 'Estimated active installations', 'baiglass' ); ?> <strong><?php echo esc_html( number_format_i18n( $active ) ); ?></strong></p>
		<?php endif; ?>
		<p><a href="https://wordpress.org/themes/baiglass/"><?php esc_html_e( 'View WordPress.org installation statistics', 'baiglass' ); ?></a></p>
	<?php else : ?>
		<p><?php esc_html_e( 'After activation, the GitHub edition automatically sends one randomly generated installation ID to the configured service. The request contains no site address, account data, or visitor activity. Hosting infrastructure may record the connecting server IP. The count represents all registered installations, including sites that later switch themes.', 'baiglass' ); ?></p>
		<?php $count = baiglass_installation_endpoint() ? get_transient( 'baiglass_installation_count' ) : false; ?>
		<?php if ( false !== $count ) : ?>
			<p><?php esc_html_e( 'Registered installations', 'baiglass' ); ?> <strong><?php echo esc_html( number_format_i18n( $count ) ); ?></strong></p>
		<?php elseif ( baiglass_installation_endpoint() ) : ?>
			<p><?php esc_html_e( 'The installation count will appear after the next automatic check.', 'baiglass' ); ?></p>
		<?php else : ?>
			<p><?php esc_html_e( 'Installation reporting is inactive on this site.', 'baiglass' ); ?></p>
		<?php endif; ?>
	<?php endif;
}
