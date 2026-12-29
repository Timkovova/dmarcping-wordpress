<?php
/**
 * Plugin Name:       DMARCPing — Website, SSL, DMARC, Sitemap & WooCommerce Feed Monitor
 * Plugin URI:        https://dmarcping.com/monitoring/woocommerce
 * Description:       On-demand website uptime, TTFB, SSL expiry, DMARC/SPF email security, robots.txt, XML sitemap, and WooCommerce product XML feed auditor with 1-click 24/7 Telegram, WhatsApp & Email monitoring.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Tested up to:      6.8
 * Requires PHP:      7.4
 * Author:            Volodymyr Tymko
 * Author URI:        https://dmarcping.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       dmarcping-monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'DMARCPING_MONITOR_VERSION', '1.0.0' );
define( 'DMARCPING_MONITOR_MCP_URL', 'https://dmarcping.com/mcp' );

/**
 * Return current site hostname normalized for audit.
 *
 * @return string
 */
function dmarcping_monitor_get_domain() {
	$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
	$host = strtolower( trim( $host ) );
	if ( 0 === strpos( $host, 'www.' ) ) {
		$host = substr( $host, 4 );
	}
	return sanitize_text_field( $host );
}

/**
 * Return saved plugin settings with sensible defaults.
 *
 * @return array<string, string>
 */
function dmarcping_monitor_get_settings() {
	$defaults = array(
		'domain'       => dmarcping_monitor_get_domain(),
		'sitemap_url'  => home_url( '/wp-sitemap.xml' ),
		'xml_feed_url' => '',
	);
	$saved = get_option( 'dmarcping_monitor_settings', array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}
	return array(
		'domain'       => ! empty( $saved['domain'] ) ? sanitize_text_field( (string) $saved['domain'] ) : $defaults['domain'],
		'sitemap_url'  => isset( $saved['sitemap_url'] ) ? esc_url_raw( (string) $saved['sitemap_url'] ) : $defaults['sitemap_url'],
		'xml_feed_url' => isset( $saved['xml_feed_url'] ) ? esc_url_raw( (string) $saved['xml_feed_url'] ) : '',
	);
}

/**
 * Call DMARCPing public JSON-RPC MCP endpoint (invoked ONLY on explicit admin action).
 *
 * @param string               $tool_name MCP tool identifier.
 * @param array<string, mixed> $args      Tool arguments.
 * @return array<string, mixed>|\WP_Error
 */
function dmarcping_monitor_call_mcp( $tool_name, $args ) {
	$payload = wp_json_encode(
		array(
			'jsonrpc' => '2.0',
			'id'      => 1,
			'method'  => 'tools/call',
			'params'  => array(
				'name'      => (string) $tool_name,
				'arguments' => $args,
			),
		)
	);

	$response = wp_remote_post(
		DMARCPING_MONITOR_MCP_URL,
		array(
			'timeout' => 20,
			'headers' => array(
				'Content-Type' => 'application/json; charset=utf-8',
				'User-Agent'   => 'DMARCPing-WP-Plugin/' . DMARCPING_MONITOR_VERSION,
			),
			'body'    => $payload,
		)
	);

	if ( is_wp_error( $response ) ) {
		return $response;
	}

	$code = (int) wp_remote_retrieve_response_code( $response );
	if ( $code < 200 || $code >= 300 ) {
		return new WP_Error( 'dmarcping_http_error', sprintf( 'DMARCPing API returned HTTP %d.', $code ) );
	}

	$raw = wp_remote_retrieve_body( $response );
	$rpc = json_decode( $raw, true );
	if ( ! is_array( $rpc ) || empty( $rpc['result']['content'][0]['text'] ) ) {
		return new WP_Error( 'dmarcping_bad_json', 'Unexpected response format from DMARCPing.' );
	}

	$data = json_decode( (string) $rpc['result']['content'][0]['text'], true );
	if ( ! is_array( $data ) ) {
		return new WP_Error( 'dmarcping_bad_payload', 'Could not decode audit report.' );
	}

	if ( ! empty( $rpc['result']['isError'] ) ) {
		$msg = ! empty( $data['error'] ) ? (string) $data['error'] : 'Audit error';
		return new WP_Error( 'dmarcping_tool_error', $msg );
	}

	return $data;
}

/**
 * Register Tools -> DMARCPing Audit admin page.
 */
function dmarcping_monitor_register_menu() {
	add_management_page(
		__( 'DMARCPing Site & Feed Audit', 'dmarcping-monitor' ),
		__( 'DMARCPing Audit', 'dmarcping-monitor' ),
		'manage_options',
		'dmarcping-monitor',
		'dmarcping_monitor_render_admin_page'
	);
}
add_action( 'admin_menu', 'dmarcping_monitor_register_menu' );

/**
 * Enqueue clean admin CSS on plugin page and main WP Dashboard.
 *
 * @param string $hook_suffix Current admin page hook.
 */
function dmarcping_monitor_admin_styles( $hook_suffix ) {
	if ( 'tools_page_dmarcping-monitor' !== $hook_suffix && 'index.php' !== $hook_suffix ) {
		return;
	}
	$css = '
		.dmarcping-wrap { max-width: 960px; margin-top: 18px; }
		.dmarcping-card { background: #fff; border: 1px solid #dcdcde; border-radius: 10px; padding: 20px 24px; margin-bottom: 18px; box-shadow: 0 1px 2px rgba(0,0,0,0.04); }
		.dmarcping-score-row { display: flex; align-items: center; gap: 18px; flex-wrap: wrap; }
		.dmarcping-badge-circle { width: 68px; height: 68px; border-radius: 50%; display: flex; flex-direction: column; align-items: center; justify-content: center; font-weight: 800; border: 3px solid #16a34a; background: #dcfce7; color: #15803d; }
		.dmarcping-badge-circle.is-warn { border-color: #d97706; background: #fef3c7; color: #b45309; }
		.dmarcping-badge-circle.is-bad { border-color: #dc2626; background: #fee2e2; color: #b91c1c; }
		.dmarcping-badge-circle strong { font-size: 20px; line-height: 1.1; }
		.dmarcping-badge-circle span { font-size: 11px; font-weight: 700; }
		.dmarcping-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 12px; margin-top: 16px; }
		.dmarcping-tile { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 14px; }
		.dmarcping-tile h4 { margin: 0 0 6px; font-size: 13px; color: #334155; }
		.dmarcping-tile p { margin: 0; font-size: 14px; font-weight: 600; color: #0f172a; word-break: break-word; }
		.dmarcping-cta-bar { background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 10px; padding: 16px 20px; display: flex; align-items: center; justify-content: space-between; gap: 14px; flex-wrap: wrap; }
	';
	wp_add_inline_style( 'wp-admin', $css );
}
add_action( 'admin_enqueue_scripts', 'dmarcping_monitor_admin_styles' );

/**
 * Add Settings / Audit link in Plugins list table.
 *
 * @param array<int, string> $links Existing action links.
 * @return array<int, string>
 */
function dmarcping_monitor_action_links( $links ) {
	$url  = admin_url( 'tools.php?page=dmarcping-monitor' );
	$link = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Run Audit', 'dmarcping-monitor' ) . '</a>';
	array_unshift( $links, $link );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'dmarcping_monitor_action_links' );

/**
 * Register WP Admin Dashboard summary widget.
 */
function dmarcping_monitor_add_dashboard_widget() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	wp_add_dashboard_widget(
		'dmarcping_monitor_dashboard_widget',
		__( 'DMARCPing — Domain, SSL, DMARC & WooCommerce Feed Health', 'dmarcping-monitor' ),
		'dmarcping_monitor_render_dashboard_widget'
	);
}
add_action( 'wp_dashboard_setup', 'dmarcping_monitor_add_dashboard_widget' );

/**
 * Render WP Admin Dashboard widget using cached transient (zero automatic background HTTP requests).
 */
function dmarcping_monitor_render_dashboard_widget() {
	$cached    = get_transient( 'dmarcping_last_audit' );
	$tool_page = admin_url( 'tools.php?page=dmarcping-monitor' );
	$settings  = dmarcping_monitor_get_settings();
	$reg_url   = add_query_arg( 'domain', rawurlencode( $settings['domain'] ), 'https://dmarcping.com/register' );

	if ( is_array( $cached ) && ! empty( $cached['domain_audit'] ) && is_array( $cached['domain_audit'] ) ) {
		$d     = $cached['domain_audit'];
		$score = isset( $d['score'] ) ? (int) $d['score'] : 0;
		$grade = isset( $d['grade'] ) ? (string) $d['grade'] : 'C';
		echo '<p><strong>' . esc_html( (string) ( $d['domain'] ?? $settings['domain'] ) ) . ':</strong> ';
		echo esc_html( sprintf( '%d/100 (%s)', $score, $grade ) );
		echo ' &middot; HTTP ' . esc_html( (string) ( $d['http_code'] ?? 0 ) ) . ' (' . esc_html( (string) ( $d['ttfb_ms'] ?? 0 ) ) . ' ms)';
		echo ' &middot; SSL: ' . esc_html( (string) ( $d['ssl_days_left'] ?? 'N/A' ) ) . 'd';
		echo ' &middot; DMARC: ' . esc_html( strtoupper( (string) ( $d['dmarc_status'] ?? 'unknown' ) ) ) . '</p>';
	} else {
		echo '<p>' . esc_html__( 'Run an instant on-demand check of your HTTP uptime, SSL expiry, DMARC/SPF email authentication, XML sitemap, and WooCommerce product feed.', 'dmarcping-monitor' ) . '</p>';
	}

	echo '<p><a class="button button-primary" href="' . esc_url( $tool_page ) . '">' . esc_html__( 'Open DMARCPing Audit', 'dmarcping-monitor' ) . '</a> ';
	echo '<a class="button" href="' . esc_url( $reg_url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( '24/7 Telegram & WhatsApp Alerts', 'dmarcping-monitor' ) . '</a></p>';
}

/**
 * Render Tools -> DMARCPing Audit page and handle explicit admin scan submissions.
 */
function dmarcping_monitor_render_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to access this page.', 'dmarcping-monitor' ) );
	}

	$settings  = dmarcping_monitor_get_settings();
	$error_msg = '';

	if ( isset( $_POST['dmarcping_run_scan'] ) ) {
		check_admin_referer( 'dmarcping_run_audit', 'dmarcping_nonce' );

		$domain       = isset( $_POST['dmarcping_domain'] ) ? sanitize_text_field( wp_unslash( $_POST['dmarcping_domain'] ) ) : $settings['domain'];
		$sitemap_url  = isset( $_POST['dmarcping_sitemap_url'] ) ? esc_url_raw( wp_unslash( $_POST['dmarcping_sitemap_url'] ) ) : '';
		$xml_feed_url = isset( $_POST['dmarcping_xml_feed_url'] ) ? esc_url_raw( wp_unslash( $_POST['dmarcping_xml_feed_url'] ) ) : '';

		$domain = preg_replace( '#^https?://#i', '', $domain );
		$domain = trim( (string) strtok( (string) $domain, '/' ) );

		$settings = array(
			'domain'       => $domain,
			'sitemap_url'  => $sitemap_url,
			'xml_feed_url' => $xml_feed_url,
		);
		update_option( 'dmarcping_monitor_settings', $settings, false );

		$dom_res = dmarcping_monitor_call_mcp( 'audit_domain', array( 'domain' => $domain ) );
		if ( is_wp_error( $dom_res ) ) {
			$error_msg = $dom_res->get_error_message();
		} else {
			$bundle = array(
				'checked_at'   => time(),
				'domain_audit' => $dom_res,
				'sitemap'      => null,
				'xml_feed'     => null,
			);
			if ( '' !== $sitemap_url ) {
				$sm_res = dmarcping_monitor_call_mcp( 'check_sitemap', array( 'url' => $sitemap_url ) );
				if ( ! is_wp_error( $sm_res ) ) {
					$bundle['sitemap'] = $sm_res;
				}
			}
			if ( '' !== $xml_feed_url ) {
				$xf_res = dmarcping_monitor_call_mcp( 'check_xml_feed', array( 'url' => $xml_feed_url ) );
				if ( ! is_wp_error( $xf_res ) ) {
					$bundle['xml_feed'] = $xf_res;
				}
			}
			set_transient( 'dmarcping_last_audit', $bundle, 15 * MINUTE_IN_SECONDS );
		}
	}

	$cached     = get_transient( 'dmarcping_last_audit' );
	$reg_params = array( 'domain' => $settings['domain'] );
	if ( '' !== $settings['xml_feed_url'] ) {
		$reg_params['feed_url']  = $settings['xml_feed_url'];
		$reg_params['feed_kind'] = 'xml';
	} elseif ( '' !== $settings['sitemap_url'] ) {
		$reg_params['feed_url']  = $settings['sitemap_url'];
		$reg_params['feed_kind'] = 'sitemap';
	}
	$register_url = add_query_arg( $reg_params, 'https://dmarcping.com/register' );
	?>
	<div class="wrap dmarcping-wrap">
		<h1><?php esc_html_e( 'DMARCPing — Website, SSL, DMARC, Sitemap & WooCommerce XML Feed Audit', 'dmarcping-monitor' ); ?></h1>

		<?php if ( '' !== $error_msg ) : ?>
			<div class="notice notice-error"><p><?php echo esc_html( $error_msg ); ?></p></div>
		<?php endif; ?>

		<div class="dmarcping-card">
			<form method="post" action="">
				<?php wp_nonce_field( 'dmarcping_run_audit', 'dmarcping_nonce' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="dmarcping_domain"><?php esc_html_e( 'Domain to Audit', 'dmarcping-monitor' ); ?></label></th>
						<td>
							<input name="dmarcping_domain" type="text" id="dmarcping_domain" value="<?php echo esc_attr( $settings['domain'] ); ?>" class="regular-text" required />
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="dmarcping_sitemap_url"><?php esc_html_e( 'XML Sitemap URL (optional)', 'dmarcping-monitor' ); ?></label></th>
						<td>
							<input name="dmarcping_sitemap_url" type="url" id="dmarcping_sitemap_url" value="<?php echo esc_attr( $settings['sitemap_url'] ); ?>" class="large-text" placeholder="<?php echo esc_attr( home_url( '/wp-sitemap.xml' ) ); ?>" />
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="dmarcping_xml_feed_url"><?php esc_html_e( 'WooCommerce / Google Merchant XML Feed URL (optional)', 'dmarcping-monitor' ); ?></label></th>
						<td>
							<input name="dmarcping_xml_feed_url" type="url" id="dmarcping_xml_feed_url" value="<?php echo esc_attr( $settings['xml_feed_url'] ); ?>" class="large-text" placeholder="https://example.com/wp-content/uploads/woo-feed/google/xml/feed.xml" />
							<p class="description"><?php esc_html_e( 'Supports Google Merchant Center, Meta Catalog, YML, and custom WooCommerce XML feeds.', 'dmarcping-monitor' ); ?></p>
						</td>
					</tr>
				</table>
				<p class="submit">
					<button type="submit" name="dmarcping_run_scan" value="1" class="button button-primary button-hero"><?php esc_html_e( 'Run Live Audit via DMARCPing', 'dmarcping-monitor' ); ?></button>
				</p>
			</form>
		</div>

		<?php if ( is_array( $cached ) && ! empty( $cached['domain_audit'] ) && is_array( $cached['domain_audit'] ) ) : ?>
			<?php
			$d         = $cached['domain_audit'];
			$score     = isset( $d['score'] ) ? (int) $d['score'] : 0;
			$grade     = isset( $d['grade'] ) ? (string) $d['grade'] : 'C';
			$badge_cls = $score >= 85 ? '' : ( $score >= 60 ? ' is-warn' : ' is-bad' );
			$rep_url   = ! empty( $d['full_report_url'] ) ? (string) $d['full_report_url'] : ( 'https://dmarcping.com/check/' . rawurlencode( $settings['domain'] ) );
			?>
			<div class="dmarcping-card">
				<div class="dmarcping-score-row">
					<div class="dmarcping-badge-circle<?php echo esc_attr( $badge_cls ); ?>">
						<strong><?php echo esc_html( $grade ); ?></strong>
						<span><?php echo esc_html( $score . '/100' ); ?></span>
					</div>
					<div>
						<h2 style="margin:0 0 4px;"><?php echo esc_html( (string) ( $d['domain'] ?? $settings['domain'] ) ); ?></h2>
						<p style="margin:0;">
							<a href="<?php echo esc_url( $rep_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open Full 8-Card Interactive Report on DMARCPing.com →', 'dmarcping-monitor' ); ?></a>
						</p>
					</div>
				</div>

				<div class="dmarcping-grid">
					<div class="dmarcping-tile">
						<h4><?php esc_html_e( 'HTTP & TTFB Speed', 'dmarcping-monitor' ); ?></h4>
						<p>HTTP <?php echo esc_html( (string) ( $d['http_code'] ?? 0 ) ); ?> &middot; <?php echo esc_html( (string) ( $d['ttfb_ms'] ?? 0 ) ); ?> ms</p>
					</div>
					<div class="dmarcping-tile">
						<h4><?php esc_html_e( 'SSL Certificate', 'dmarcping-monitor' ); ?></h4>
						<p><?php echo isset( $d['ssl_days_left'] ) ? esc_html( sprintf( '%d days remaining', (int) $d['ssl_days_left'] ) ) : esc_html__( 'Check SSL', 'dmarcping-monitor' ); ?></p>
					</div>
					<div class="dmarcping-tile">
						<h4><?php esc_html_e( 'DMARC & SPF Email Auth', 'dmarcping-monitor' ); ?></h4>
						<p>DMARC: <?php echo esc_html( strtoupper( (string) ( $d['dmarc_status'] ?? 'missing' ) ) ); ?> &middot; SPF: <?php echo esc_html( strtoupper( (string) ( $d['spf_status'] ?? 'missing' ) ) ); ?></p>
					</div>
					<div class="dmarcping-tile">
						<h4><?php esc_html_e( 'robots.txt Indexing', 'dmarcping-monitor' ); ?></h4>
						<p><?php echo ! empty( $d['robots_disallow_all'] ) ? esc_html__( 'BLOCKED (Disallow: /)', 'dmarcping-monitor' ) : esc_html__( 'OK (Crawl Allowed)', 'dmarcping-monitor' ); ?></p>
					</div>

					<?php if ( ! empty( $cached['sitemap'] ) && is_array( $cached['sitemap'] ) ) : ?>
						<?php $sm = $cached['sitemap']; ?>
						<div class="dmarcping-tile">
							<h4><?php esc_html_e( 'XML Sitemap', 'dmarcping-monitor' ); ?></h4>
							<p>HTTP <?php echo esc_html( (string) ( $sm['http_code'] ?? 0 ) ); ?> &middot; <?php echo ! empty( $sm['valid_xml'] ) ? 'Valid XML' : 'Invalid XML'; ?> &middot; <?php echo esc_html( (string) ( $sm['urls_count'] ?? 0 ) ); ?> URLs</p>
						</div>
					<?php endif; ?>

					<?php if ( ! empty( $cached['xml_feed'] ) && is_array( $cached['xml_feed'] ) ) : ?>
						<?php $xf = $cached['xml_feed']; ?>
						<div class="dmarcping-tile">
							<h4><?php esc_html_e( 'WooCommerce XML Feed', 'dmarcping-monitor' ); ?></h4>
							<p>HTTP <?php echo esc_html( (string) ( $xf['http_code'] ?? 0 ) ); ?> &middot; <?php echo esc_html( (string) ( $xf['items_count'] ?? 0 ) ); ?> items &middot; <?php echo esc_html( (string) ( $xf['issues_count'] ?? 0 ) ); ?> issues</p>
						</div>
					<?php endif; ?>
				</div>
			</div>
		<?php endif; ?>

		<div class="dmarcping-cta-bar">
			<div>
				<strong><?php esc_html_e( 'Want 24/7 Automated Monitoring & Instant Alerts?', 'dmarcping-monitor' ); ?></strong>
				<p style="margin:4px 0 0;"><?php esc_html_e( 'Monitor your WordPress/WooCommerce site, SSL, DMARC, XML Sitemap, and Google Merchant feed 24/7 (Free Forever plan included — instant Telegram, WhatsApp, Push, Slack & Email alerts).', 'dmarcping-monitor' ); ?></p>
			</div>
			<a class="button button-primary" href="<?php echo esc_url( $register_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Enable Free 24/7 Monitoring →', 'dmarcping-monitor' ); ?></a>
		</div>
	</div>
	<?php
}
