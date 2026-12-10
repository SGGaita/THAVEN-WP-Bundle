<?php
/**
 * Helper functions.
 *
 * @package THAVEN
 */

/**
 * Functions tests.
 */
class Test_Thaven_Functions extends Thaven_TestCase {

	public function test_parse_specs_keeps_order_and_skips_bad_lines() {
		$s = thaven_parse_specs( "Processor: Core i7\nnonsense\nRAM : 16GB DDR4\nDisplay: 14\" FHD: IPS\n" );
		$this->assertSame( array( 'Processor', 'RAM', 'Display' ), array_keys( $s ) );
		$this->assertSame( '14" FHD: IPS', $s['Display'] );
		$this->assertSame( "Processor: Core i7\nRAM: 16GB DDR4\nDisplay: 14\" FHD: IPS", thaven_specs_to_text( $s ) );
	}

	public function test_parse_lines_splits_commas_and_dedupes() {
		$this->assertSame( array( 'Latitude 5490', 'Latitude 5480' ), thaven_parse_lines( "Latitude 5490, Latitude 5480\n\nLatitude 5490" ) );
	}

	public function test_kenyan_mobile_numbers() {
		foreach ( array( '0712345678', '0712 345 678', '+254712345678', '254112345678', '0110-345-678' ) as $ok ) {
			$this->assertTrue( thaven_is_ke_mobile( $ok ), $ok );
		}
		foreach ( array( '071234567', '0812345678', '+255712345678', 'abc' ) as $bad ) {
			$this->assertFalse( thaven_is_ke_mobile( $bad ), $bad );
		}
	}

	public function test_whatsapp_number_and_url() {
		Thaven_Settings::update( array( 'whatsapp_number' => '0712 000 000' ) );
		$this->assertSame( '254712000000', thaven_wa_number() );
		$this->assertSame( 'https://wa.me/254712000000?text=Hi%20there', thaven_wa_url( 'Hi there' ) );
		Thaven_Settings::update( array( 'whatsapp_number' => '' ) );
		$this->assertSame( '', thaven_wa_url( 'x' ) );
	}

	public function test_conditions_are_filterable() {
		add_filter(
			'thaven_conditions',
			function ( $c ) {
				$c['grade-c'] = array(
					'label'       => 'Grade C',
					'badge'       => 'C',
					'class'       => 'c',
					'description' => '',
				);
				return $c;
			}
		);
		$this->assertArrayHasKey( 'grade-c', thaven_conditions() );
		$p = $this->product( array( 'cond' => 'grade-c' ) );
		$this->assertSame( 'grade-c', thaven_product_condition( $p ) );
	}

	public function test_unknown_condition_is_empty() {
		$p = $this->product( array( 'cond' => 'shiny' ) );
		$this->assertSame( '', thaven_product_condition( $p ) );
	}
}
