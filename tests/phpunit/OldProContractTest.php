<?php

namespace PluginEver\MinMaxQuantities\Tests;

/**
 * Pins the contract Pro 1.x relies on: the two static cart callbacks, their priority, and the boot action.
 *
 * @since   2.4.4
 * @package PluginEver\MinMaxQuantities\Tests
 */
class OldProContractTest extends TestCase {

	// Tests: add_to_cart_validation and check_cart_items exist as static methods.
	// Breaks: either becoming an instance method, a closure, or being renamed.
	// Why: Pro 1.x removes them by their exact class and method string; a rename silently leaves both checks running.
	public function testTheProCallbacksAreStaticMethods(): void {
		foreach ( array( 'add_to_cart_validation', 'check_cart_items' ) as $method ) {
			$reflection = new \ReflectionMethod( 'PluginEver\MinMaxQuantities\Cart', $method );

			$this->assertTrue( $reflection->isStatic(), $method . ' must be static' );
		}
	}

	// Tests: both callbacks are hooked at priority 20, the priority Pro removes them at.
	// Breaks: the priority moved in Cart::register.
	// Why: Pro's remove_filter and remove_action must pass the same priority to match the registration.
	public function testTheProCallbacksAreHookedAtPriorityTwenty(): void {
		$this->assertSame( 20, has_filter( 'woocommerce_add_to_cart_validation', 'PluginEver\MinMaxQuantities\Cart::add_to_cart_validation' ) );
		$this->assertSame( 20, has_action( 'woocommerce_check_cart_items', 'PluginEver\MinMaxQuantities\Cart::check_cart_items' ) );
	}

	// Tests: Pro 1.x's exact remove calls unhook both callbacks, and the hooks are gone afterwards.
	// Breaks: the callbacks renamed, moved off the hook, or registered with a different priority.
	// Why: if removal fails, Pro and free both enforce every limit and shoppers see double errors.
	public function testTheProRemoveCallsUnhookBothCallbacks(): void {
		$this->assertTrue( remove_filter( 'woocommerce_add_to_cart_validation', 'PluginEver\\MinMaxQuantities\\Cart::add_to_cart_validation', 20 ) );
		$this->assertTrue( remove_action( 'woocommerce_check_cart_items', 'PluginEver\\MinMaxQuantities\\Cart::check_cart_items', 20 ) );

		$this->assertFalse( has_filter( 'woocommerce_add_to_cart_validation', 'PluginEver\\MinMaxQuantities\\Cart::add_to_cart_validation' ) );
		$this->assertFalse( has_action( 'woocommerce_check_cart_items', 'PluginEver\\MinMaxQuantities\\Cart::check_cart_items' ) );
	}

	// Tests: the wc_min_max_quantities_loaded action has fired once the suite booted the plugin.
	// Breaks: the do_action in Plugin::boot removed or renamed.
	// Why: Pro 1.x boots on this action at priority 0; if it never fires, Pro never loads.
	public function testTheLoadedActionFiresWhenThePluginBoots(): void {
		$this->assertGreaterThan( 0, did_action( 'wc_min_max_quantities_loaded' ) );
	}
}
