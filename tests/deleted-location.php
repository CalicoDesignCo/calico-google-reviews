<?php
require '/wordpress/wp-load.php';
require '/plugin/calico-google-reviews.php';
CGR_Plugin::activate();
$db = new CGR_Database();
$api = new CGR_Google_API();
$frontend = new CGR_Frontend( $db, $api );
function location_check( $ok, $message ) { if ( ! $ok ) { throw new RuntimeException( $message ); } }
$api->get_locations();
$north = $api->create_location( 'North Salon' );
$south = $api->create_location( 'South Salon' );
$api->update_location( $north, array( 'place_id' => 'NorthPlace' ) );
foreach ( array( 'location:primary' => 'Deleted Business Reviewer', 'location:' . $north => 'North Reviewer', 'location:' . $south => 'South Reviewer', 'places:NorthPlace' => 'Legacy North Reviewer' ) as $key => $name ) {
	$db->upsert_review( array( 'location_key' => $key, 'external_id' => $name, 'source' => 'outscraper', 'reviewer_name' => $name, 'rating' => 5, 'review_text' => 'Stored location fixture.', 'create_time' => gmdate( 'Y-m-d H:i:s' ), 'update_time' => gmdate( 'Y-m-d H:i:s' ), 'last_seen_at' => gmdate( 'Y-m-d H:i:s' ), 'expires_at' => gmdate( 'Y-m-d H:i:s', time() + DAY_IN_SECONDS ) ) );
}
$display = array( 'location' => 'all', 'source' => 'outscraper', 'limit' => 100, 'custom_template' => 'yes', 'elements' => array( 'name', 'location_name' ) );
location_check( false !== strpos( $frontend->render( $display ), 'Deleted Business Reviewer' ), 'Configured primary should initially appear' );
location_check( true === $api->delete_location( 'primary' ), 'Primary deletion failed' );
$html = $frontend->render( $display );
location_check( false === strpos( $html, 'Deleted Business Reviewer' ), 'Deleted primary leaked into public All locations' );
foreach ( array( 'North Reviewer', 'South Reviewer', 'Legacy North Reviewer', 'North Salon', 'South Salon' ) as $text ) { location_check( false !== strpos( $html, $text ), 'Missing active location content: ' . $text ); }
location_check( 1 === count( $db->get_reviews( 'location:primary', 100 ) ), 'Deleted profile reviews were destroyed' );
location_check( 4 === count( $db->get_export_reviews( 100, 0 ) ), 'Export lost retained reviews' );
location_check( 4 === $db->count_display_reviews( 'all' ), 'Admin library should retain all four reviews' );
$scope = new ReflectionMethod( CGR_Frontend::class, 'display_location_keys' );
$scope->setAccessible( true );
$keys = $scope->invoke( $frontend, 'all' );
location_check( 3 === $db->count_display_reviews( 'outscraper', array(), false, $keys ), 'Public pagination total includes deleted location' );
$names = array();
for ( $offset = 0; $offset < 3; $offset++ ) { $rows = $db->get_display_reviews( 'outscraper', 1, array(), false, $offset, $keys ); $names[] = $rows[0]['reviewer_name']; }
location_check( ! in_array( 'Deleted Business Reviewer', $names, true ) && 3 === count( array_unique( $names ) ), 'Later public batches have incorrect scope' );
location_check( 3 === $db->get_rating_summary( $keys )['total'], 'Combined stored summary includes deleted profile' );
location_check( false !== strpos( $frontend->render( array_merge( $display, array( 'location' => $north ) ) ), 'Legacy North Reviewer' ), 'Single-location legacy aliases broke' );
echo "Deleted-primary public feed, active labels, legacy aliases, pagination, summary and recovery checks passed.\n";
