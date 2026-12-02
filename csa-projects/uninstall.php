<?php
/**
 * Removes settings only. Projects, images and their data stay in the database;
 * delete them from the Projects list first if you want them gone.
 */
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
delete_option( 'csap_settings' );
delete_option( 'csap_version' );
delete_option( 'csap_import_prepared' );
delete_option( 'csap_import_token' );
remove_role( 'csap_moderator' );
delete_option( 'csap_pages' );
