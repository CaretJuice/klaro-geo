<?php
/**
 * The version hash that external tools read from the dataLayer: it changes when
 * the configuration in force changes, and only then.
 *
 * (The plugin version is part of the hash too; a test cannot change the
 * KLARO_GEO_VERSION constant, so that input is covered by reading the code.)
 */
class KlaroGeoVersionHashTest extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();

		update_option(
			'klaro_geo_templates',
			array(
				'default' => array(
					'name'            => 'Default Template',
					'config'          => array( 'default' => false ),
					'plugin_settings' => array( 'enable_consent_logging' => true ),
				),
				'strict'  => array(
					'name'            => 'Strict Template',
					'config'          => array( 'default' => false ),
					'plugin_settings' => array( 'enable_consent_logging' => true ),
				),
			)
		);
		Klaro_Geo_Template_Settings::clear_instance_cache();
	}

	private function hash( $template = 'default' ) {
		return klaro_geo_version_hash(
			klaro_geo_build_template_payload(
				$template,
				Klaro_Geo_Template_Settings::get_instance()->get(),
				Klaro_Geo_Service_Settings::get_instance()->get()
			)
		);
	}

	public function test_the_page_carries_the_hash_and_the_plugin_version() {
		$rendered = klaro_geo_get_frontend_payload();

		$this->assertMatchesRegularExpression( '/^[0-9a-f]{64}$/', $rendered['consent_data']['versionHash'] );
		$this->assertSame( $this->hash(), $rendered['consent_data']['versionHash'] );
		$this->assertSame( KLARO_GEO_VERSION, $rendered['consent_data']['pluginVersion'] );
	}

	public function test_the_hash_is_stable_while_nothing_changes() {
		$this->assertSame( $this->hash(), $this->hash() );
	}

	public function test_editing_the_template_wording_changes_the_hash() {
		$before = $this->hash();

		$templates = get_option( 'klaro_geo_templates' );
		$templates['default']['config']['translations']['zz']['consentModal']['title'] = 'New wording';
		update_option( 'klaro_geo_templates', $templates );
		Klaro_Geo_Template_Settings::clear_instance_cache();

		$this->assertNotSame( $before, $this->hash() );
	}

	public function test_a_setting_outside_the_klaro_config_changes_the_hash() {
		$before = $this->hash();

		update_option( 'klaro_geo_consent_mode_type', 'advanced' );

		$this->assertNotSame( $before, $this->hash(), 'consent mode type' );
	}

	public function test_turning_receipts_on_or_off_changes_the_hash() {
		update_option( 'klaro_geo_enable_consent_receipts', false );
		$before = $this->hash();

		update_option( 'klaro_geo_enable_consent_receipts', true );

		$this->assertNotSame( $before, $this->hash() );
	}

	public function test_each_template_has_its_own_hash() {
		$this->assertNotSame( $this->hash( 'default' ), $this->hash( 'strict' ) );
	}

	public function test_client_mode_gives_every_template_entry_its_hash() {
		update_option( 'klaro_geo_geo_resolution_mode', 'client' );

		$templates = klaro_geo_get_frontend_payload()['payload']['templates'];

		$this->assertNotEmpty( $templates );
		foreach ( $templates as $key => $entry ) {
			$this->assertSame( $this->hash( $key ), $entry['versionHash'], $key );
		}
	}
}
