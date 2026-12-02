<?php
//phpcs:ignoreFile

namespace PluginEver\MinMaxQuantities\Tests\Admin;

use PluginEver\MinMaxQuantities\Admin\Feedback;
use PluginEver\MinMaxQuantities\Tests\TestCase;

/**
 * Tests for the deactivation survey.
 */
class FeedbackTest extends TestCase {

	/**
	 * Register the component.
	 *
	 * @return void
	 */
	public function setUp(): void {
		parent::setUp();
		remove_all_actions( 'admin_footer' );
		$this->boot_component( Feedback::class );
	}

	/**
	 * Reset the screen.
	 *
	 * @return void
	 */
	public function tearDown(): void {
		set_current_screen( 'front' );
		parent::tearDown();
	}

	/**
	 * Post to the ajax action and return the JSON reply.
	 *
	 * @param array<string, mixed> $post Request values.
	 * @return array<string, mixed>
	 */
	private function ajax( array $post ): array {
		$_POST = $_REQUEST = $post;
		add_filter( 'wp_doing_ajax', '__return_true' );
		add_filter( 'wp_die_ajax_handler', static fn() => static function ( $message ) { throw new \WPDieException( (string) $message ); } );
		ob_start();
		try {
			do_action( 'wp_ajax_wc_min_max_quantities_feedback' );
		} catch ( \WPDieException $e ) {
			$out = ob_get_clean();
			return (array) json_decode( '' !== $out ? $out : $e->getMessage(), true );
		}
		ob_end_clean();

		return array();
	}

	// Tests: the modal is printed on the Plugins screen and nowhere else.
	// Breaks: render_modal unhooked or the screen check removed.
	// Why: the survey must open only when deactivating.
	public function testTheModalIsPrintedOnThePluginsScreenOnly(): void {
		set_current_screen( 'dashboard' );
		ob_start();
		do_action( 'admin_footer' );
		$this->assertStringNotContainsString( 'wc-min-max-quantities-feedback', ob_get_clean() );

		set_current_screen( 'plugins' );
		ob_start();
		do_action( 'admin_footer' );
		$html = ob_get_clean();
		$this->assertStringContainsString( 'id="wc-min-max-quantities-feedback"', $html );
		$this->assertStringContainsString( plugin_basename( WCMMQ_FILE ), $html );
	}

	// Tests: an administrator's answer is sent to the endpoint and acknowledged.
	// Breaks: submit_feedback unhooked or the body changed.
	// Why: deactivation reasons guide the roadmap.
	public function testAnAdministratorsAnswerIsSent(): void {
		$this->as_admin();
		$sent = array();
		add_filter( 'wc_min_max_quantities_feedback_endpoint', static fn() => 'https://example.org/feedback' );
		add_filter(
			'pre_http_request',
			function ( $pre, $args, $url ) use ( &$sent ) {
				$sent = array( $url, $args['body']['reason'], $args['body']['details'] );
				return array( 'response' => array( 'code' => 200 ), 'body' => '' );
			},
			10,
			3
		);

		$reply = $this->ajax( array( 'nonce' => wp_create_nonce( 'wc_min_max_quantities_feedback' ), 'reason' => 'other<b>', 'details' => 'Too slow' ) );

		$this->assertTrue( $reply['success'] );
		$this->assertSame( array( 'https://example.org/feedback', 'other', 'Too slow' ), $sent );
	}

	// Tests: a bad nonce is refused, and a user who cannot activate plugins gets an error.
	// Breaks: either check removed.
	// Why: anyone could post to the endpoint from the site.
	public function testABadNonceOrAMissingCapabilityIsRefused(): void {
		$this->as_admin();
		$this->assertSame( array( -1 ), $this->ajax( array( 'nonce' => 'bad', 'reason' => 'other' ) ) );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'subscriber' ) ) );
		$reply = $this->ajax( array( 'nonce' => wp_create_nonce( 'wc_min_max_quantities_feedback' ), 'reason' => 'other' ) );
		$this->assertFalse( $reply['success'] );
	}
}
