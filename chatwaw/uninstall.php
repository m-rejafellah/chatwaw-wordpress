<?php
// Runs when the plugin is deleted from WordPress: remove the one option it stored.
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'chatwaw_settings' );
