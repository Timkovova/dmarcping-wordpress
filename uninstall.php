<?php
/**
 * Cleanly remove DMARCPing Monitor options and cached transients on uninstall.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'dmarcping_monitor_settings' );
delete_transient( 'dmarcping_last_audit' );
