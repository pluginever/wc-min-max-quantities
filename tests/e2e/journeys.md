# Journeys

What a shopper or a store owner does with Min Max Quantities, free and Pro, one line each. A spec's title starts with
the journey's number (`J4 | ...`); `node tests/e2e/coverage.js` lists every journey with no spec. A journey is never
deleted or rewritten to match a defect: the spec is `test.fixme` with the ticket and what the shopper sees.

Tags: `@smoke` runs on every pull request, `@pro` needs Pro, `@free-only` is skipped when Pro is on.

## Storefront, classic and blocks

- **J1** — Product page quantity input starts at the global minimum. **Pass:** with a global minimum of 3, the product page quantity reads 3 and its `min` is 3.
- **J2** — Quantity input will not go above the global maximum. **Pass:** with a global maximum of 5, the input's `max` is 5 and the spinner stops there.
- **J3** — Quantity input moves by the step. **Pass:** with a step of 2, one press of the up arrow moves the quantity by 2.
- **J4** @smoke — Adding fewer than the minimum is refused with a notice naming the minimum. **Pass:** asking for 1 under a minimum of 3, the shopper is told 3 and the cart stays empty.
- **J5** @smoke — Adding more than the maximum is refused with a notice naming the maximum. **Pass:** asking for 6 under a maximum of 5, the shopper is told 5 and the cart holds nothing over 5.
- **J6** — Adding a quantity that is not a multiple of the step is refused. **Pass:** asking for 3 under a step of 2 is refused with the step named, and the cart stays empty.
- **J7** — A product with its own limits uses them, not the global ones. **Pass:** a product overriding the global minimum of 3 with 5 starts at 5 and refuses 4.
- **J8** — An excluded product can be bought in any quantity. **Pass:** an excluded product under a global minimum of 3 adds 1 to the cart with no notice.
- **J9** — Raising a cart line above the maximum in the cart is refused. **Pass:** setting a line to 6 under a maximum of 5 shows the maximum notice and checkout is blocked.
- **J10** @smoke — Lowering a cart line below the minimum blocks checkout with a notice. **Pass:** a line lowered to 1 under a minimum of 3 shows the minimum notice and the order cannot be placed.
- **J11** @smoke — An order below the minimum order quantity cannot be placed. **Pass:** with a minimum order quantity of 4 and 2 in the cart, the cart and checkout name 4 and no order is created.
- **J12** — An order above the maximum order quantity cannot be placed. **Pass:** with a maximum order quantity of 4 and 5 in the cart, checkout names 4 and no order is created.
- **J13** — An order below the minimum order amount cannot be placed. **Pass:** with a minimum order total of 50 and 20 in the cart, checkout names 50 and no order is created.
- **J14** — An order above the maximum order amount cannot be placed. **Pass:** with a maximum order total of 50 and 60 in the cart, the shopper is told 50 and no order is created.
- **J15** — Shop page add-to-cart adds the minimum quantity. **Pass:** the shop loop's Add to cart under a minimum of 3 puts 3 in the cart.
- **J16** — Two variations of one product count together toward the parent's minimum. **Pass:** 2 Small and 2 Large under a parent minimum of 4 check out with no notice.
- **J17** @smoke — A valid cart reaches the order-received page. **Pass:** 2 of a product under a minimum of 2 go through checkout as a guest to the order-received page.
- **J18** — A grouped product page respects each child's limits. **Pass:** each child's input on the grouped page carries that child's own minimum, maximum and step.
- **J19** — The mini-cart does not offer checkout while a limit is broken. **Pass:** with a line under its minimum, the mini-cart drawer shows the notice or no usable checkout button.
- **J20** — Express payment buttons are unavailable while a limit is broken. **Pass:** with a line under its minimum, no express payment button can start a payment.
- **J21** — Choosing a variation sets the quantity input to that product's minimum, maximum and step. **Pass:** choosing a variation sets the input's `min`, `max` and `step` to the limits in force for it.
- **J22** — A product whose stock is below its minimum says so in its availability text. **Pass:** with 2 in stock under a minimum of 3, the availability text says it cannot be bought.
- **J23** — A cart that breaks a limit shows the reason on the cart page and on the checkout page. **Pass:** the same notice is on both pages while the cart breaks a limit.
- **J24** — Changing the quantity in the block cart cannot go below the minimum, above the maximum or off the step. **Pass:** the block cart's stepper stays within the minimum and maximum and moves by the step.

## Admin, free

- **J30** — Saving global limits on the settings screen persists them. **Pass:** after saving and opening the screen again, every product and cart limit field holds the saved value.
- **J31** — Saving a product's own limits persists them. **Pass:** after Update, the product edit screen shows the override ticked and its minimum, maximum and step.
- **J32** — Excluding a product persists. **Pass:** after Update, Exclude Min/Max Rule stays ticked.
- **J33** — A maximum lower than the minimum is refused with a message on the field. **Pass:** saving a maximum of 2 with a minimum of 5 shows a message and keeps the old values.
- **J34** — An upgrade notice, once dismissed, is gone on the next page load and after the clock moves a week. **Pass:** the dismissed notice is absent on reload and after `letTimePass` a week.
- **J35** — Activating on a site without WooCommerce shows one notice and no error. **Pass:** with WooCommerce off, the Plugins screen shows one notice naming WooCommerce and the PHP log stays clean.
- **J36** — Every settings tab opens, and one field on it saves and shows after a reload. **Pass:** each tab opens without an error, and one saved field on it holds its value on reload.
- **J37** — The Plugins screen row has the Settings link and the documentation links, and each opens. **Pass:** Settings, Documentation and Support are on the row, and each answers with a page.
- **J38** — Deactivating from the Plugins screen opens the feedback form; skipping it deactivates the plugin. **Pass:** Deactivate opens the form, Skip leaves the plugin inactive.
- **J39** — The Min/Max panel is on the product edit screen for simple and variable products with the saved values. **Pass:** both product types show the panel with their saved values.
- **J40** — Each notice (offer, upgrade, review) shows when it is due, and is hidden when Pro is active. **Pass:** each notice shows at its time in free and none shows with Pro on.

## Pro @pro

- **J50** — A variation with its own limits uses them. **Pass:** a variation's own minimum applies on the product page and at add to cart.
- **J51** — A category's default limits apply to its products. **Pass:** a product in a category with a minimum of 4 starts at 4.
- **J52** — A category minimum quantity blocks checkout until met. **Pass:** fewer than the category minimum blocks checkout with the category named.
- **J53** — A category maximum amount blocks checkout when passed. **Pass:** more than the category's maximum amount blocks checkout.
- **J54** — A role with limits gets them; another role does not. **Pass:** a customer with the role gets its minimum; a customer without it gets the global one.
- **J55** — A guest gets the global limits and no PHP notice. **Pass:** a signed-out shopper sees the global limits and the PHP log stays clean.
- **J56** — Precedence: role beats variation beats product beats category beats global. **Pass:** with all five set, the limit in force is the role's, then each lower one as the higher is removed.
- **J57** — A product excluded from category rules is not counted toward them. **Pass:** the excluded product's quantity does not move the category total.
- **J58** — The limits list shows on the product page at the chosen position. **Pass:** the list appears at the position set in Advanced.
- **J59** — Choosing a variation updates the limits list. **Pass:** the list shows the chosen variation's limits.
- **J60** — A customised notice text appears, with its placeholder filled. **Pass:** the shopper sees the custom text with the product and limit filled in.
- **J61** — The minimum order amount is checked after coupons when that setting is on. **Pass:** a coupon taking the total under the minimum blocks checkout only with the setting on.
- **J64** — Deactivating the licence leaves the site without errors. **Pass:** with the licence off, every screen loads and the PHP log stays clean.
- **J65** — A product's minimum and maximum amount are enforced at add to cart and at checkout. **Pass:** spending under or over the product's amount limits is refused at both.
- **J66** — With "Allow combination" on, variations of one product count together; with it off, each variation stands alone. **Pass:** the same cart passes with it on and is refused with it off.
- **J67** — A category's minimum and maximum number of different products blocks checkout until met. **Pass:** too few or too many different products from the category blocks checkout.
- **J68** — Switching category limits off storewide stops every category limit. **Pass:** with the switch on, a cart that broke a category limit checks out.
- **J69** — The role limits form saves a role, and a customer with that role gets its limit. **Pass:** the saved role shows on reload and its minimum is on the product page for a customer with the role.
- **J70** — The category edit form saves a limit, and a product in the category gets it. **Pass:** the field holds its value after Update and the product page starts at it.
- **J71** — The variation panel saves a variation's limit, and the product page uses it. **Pass:** the variation shows its saved minimum after Update and the product page uses it when the variation is chosen.
- **J72** — A changed order notice and a changed category notice on the Translations tab are the texts the shopper sees. **Pass:** each changed text is the notice the shopper gets.
- **J73** — The minimum and maximum labels set in settings are the ones in the limits list. **Pass:** the list shows the labels as saved.
- **J74** — The Advanced tab opens, and one Pro field on it saves and shows after a reload. **Pass:** the field holds its value after Save Changes and a reload.
- **J75** — The Pro row on the Plugins screen has its links and the licence screen opens. **Pass:** the Pro row carries its links and the licence screen answers.

## Upgrades

- **J80** — A 2.4.4 database updated to the build under test resolves the same limits for a fixed set of products and roles. **Pass:** the resolved limits before and after the update are equal.
- **J81** — The same from 2.1.0 and from 1.1.x. **Pass:** the resolved limits from each older database equal the 2.4.4 ones.

## Features and their journeys

Every feature marked shipped in FEATURES.md.

| Feature | Journeys |
| --- | --- |
| L01 global limits | J1, J2, J3, J30 |
| L02 per-product limits | J7, J31 |
| L03 exclude a product | J8, J32 |
| L04 order item limits | J11, J12 |
| L05 order amount limits | J13, J14 |
| L06 variations count together | J16 |
| L07 per-variation limits | J50, J71 |
| L08 product amount limits | J65 |
| L09 category defaults | J51, J70 |
| L10 category totals | J52, J53, J67 |
| L11 role limits | J54, J55, J69 |
| L12 exclude from category, category off | J57, J68 |
| L13 order amount after coupons | J61 |
| L17 allow combination | J66 |
| S01 quantity inputs | J1, J2, J3, J15, J21 |
| S02 add to cart refused | J4, J5, J6 |
| S03 checkout blocked | J9, J10, J11, J23 |
| S04 blocks | J19, J24, and J1 to J23 in the blocks states |
| S06 limits list | J58, J59, J73 |
| S07 notice texts | J60, J72 |
| S10 availability text | J22 |
| A01 settings screen | J30, J36, J74 |
| A02 product fields | J31, J32, J39 |
| A03 variation and category fields | J70, J71 |
| A08 feedback form | J38 |
| C01 HPOS and blocks declared | No journey of its own: a declaration has nothing to see. Indirectly, J17 places an order on the default HPOS store and the blocks states run on the block cart and checkout without the incompatibility notice. |
| C02 WCFM, MultiVendorX | No journey: PHPUnit fires each vendor plugin's hooks (Pro tests/phpunit/Integrations). |
| D01 developer filters | No journey: filters have no screen. Pro's limits are applied through them (Cart.php:28-31), so J50 to J57 exercise them indirectly; a direct check belongs in PHPUnit. |

## Hooks and their journeys

Each `add_action` and `add_filter` in `includes/` of both plugins.

| Plugin | Hook (file:line) | Journeys |
| --- | --- | --- |
| free | woocommerce_loaded (Plugin.php:59) | J35, every journey |
| free | plugin_action_links_ (Plugin.php:60) | J37 |
| free | plugin_row_meta (Plugin.php:61) | J37 |
| free | init (Installer.php:40) | J80, J81 |
| free | woocommerce_cart_has_errors (Cart.php:22) | J10, J11, J23 |
| free | woocommerce_loop_add_to_cart_link (Cart.php:23) | J15 |
| free | woocommerce_add_to_cart_quantity (Cart.php:24) | J15 |
| free | woocommerce_quantity_input_args (Cart.php:25) | J1, J2, J3, J7, J18 |
| free | woocommerce_add_to_cart_validation (Cart.php:26) | J4, J5, J6, J14 |
| free | woocommerce_check_cart_items (Cart.php:27) | J9, J10, J11, J12, J13, J23 |
| free | woocommerce_add_to_cart_product_id (Cart.php:28) | J15, J16 |
| free | woocommerce_get_availability (Cart.php:29) | J22 |
| free | woocommerce_available_variation (Cart.php:30) | J21 |
| free | woocommerce_store_api_product_quantity_minimum (Cart.php:33) | J24, J1 in blocks |
| free | woocommerce_store_api_product_quantity_maximum (Cart.php:34) | J24 |
| free | woocommerce_store_api_product_quantity_multiple_of (Cart.php:35) | J24 |
| free | admin_init (Admin/Notices.php:30) | J34, J40 |
| free | woocommerce_product_options_general_product_data (Admin/MetaBoxes.php:24) | J31, J39 |
| free | woocommerce_process_product_meta (Admin/Actions.php:24) | J31, J32, J33 |
| free | admin_enqueue_scripts (Admin/Admin.php:55) | J30, J36 |
| free | woocommerce_screen_ids (Admin/Admin.php:56) | J36 |
| free | admin_footer_text (Admin/Admin.php:57) | J36 |
| free | update_footer (Admin/Admin.php:58) | J36 |
| free | admin_footer (Admin/Feedback.php:40) | J38 |
| free | wp_ajax_wc_min_max_quantities_feedback (Admin/Feedback.php:41) | J38 |
| free | admin_menu (Admin/Menu.php:48) | J30, J36 |
| free | load-{hook} (Admin/Menu.php:100) | J30, J36 |
| pro | wc_min_max_quantities_loaded (Plugin.php:40) | J64, every Pro journey |
| pro | wp_enqueue_scripts (Plugin.php:41) | J58, J59 |
| pro | plugin_action_links_ (Plugin.php:42) | J75 |
| pro | plugin_row_meta (Plugin.php:43) | J75 |
| pro | init (Installer.php:41) | J80, J81 |
| pro | woocommerce_{position}_add_to_cart_form (Products.php:30) | J58, J73 |
| pro | woocommerce_available_variation (Products.php:31) | J50, J59 |
| pro | wp_enqueue_scripts (Products.php:32) | J59 |
| pro | admin_enqueue_scripts (Admin/Admin.php:52) | J69, J71 |
| pro | wc_min_max_quantities_product_limits (Cart.php:28) | J50, J51, J54, J56 |
| pro | wc_min_max_quantities_cart_limits (Cart.php:29) | J54, J61 |
| pro | wc_min_max_quantity_pro_category_limits (Cart.php:30) | J52, J53, J57, J67, J68 |
| pro | wc_min_max_quantities_allow_combination (Cart.php:31) | J66 |
| pro | woocommerce_add_to_cart_validation (Cart.php:34) | J65 |
| pro | woocommerce_check_cart_items (Cart.php:35) | J52, J53, J65, J67 |
| pro | wc_min_max_quantities_settings_tabs (Admin/Settings.php:35) | J36, J74 |
| pro | wc_min_max_quantities_general_settings (Admin/Settings.php:36) | J74 |
| pro | wc_min_max_quantities_advanced_settings (Admin/Settings.php:37) | J58, J61, J68, J74 |
| pro | wc_min_max_quantities_settings_roles (Admin/Settings.php:38) | J69 |
| pro | wc_min_max_quantities_translations_settings (Admin/Settings.php:39) | J72 |
| pro | wcfm_product_manage_fields_pricing (Integrations/WCFMP.php:31) | PHPUnit (T002) |
| pro | after_wcfm_products_manage_pricing_fields (Integrations/WCFMP.php:32) | PHPUnit (T002) |
| pro | after_wcfm_products_manage_meta_save (Integrations/WCFMP.php:33) | PHPUnit (T002) |
| pro | admin_post_wcmmq_save_role (Admin/Actions.php:28) | J69 |
| pro | wp_ajax_wcmmq_pro_search_products (Admin/Actions.php:29) | PHPUnit (T002); the browser does not walk this |
| pro | wp_ajax_wcmmq_pro_search_categories (Admin/Actions.php:30) | PHPUnit (T002); the browser does not walk this |
| pro | created_term (Admin/Actions.php:31) | PHPUnit (T002); the browser does not walk this |
| pro | edit_term (Admin/Actions.php:32) | J70 |
| pro | woocommerce_process_product_meta (Admin/Actions.php:33) | PHPUnit (T002) for the save; J65 and J66 check the stored values on the storefront |
| pro | woocommerce_save_product_variation (Admin/Actions.php:34) | J71 |
| pro | mvx_frontend_dashboard_product_options_pricing (Integrations/MultiVendorX.php:30) | PHPUnit (T002) |
| pro | mvx_process_product_object (Integrations/MultiVendorX.php:31) | PHPUnit (T002) |
| pro | product_cat_edit_form_fields (Admin/MetaBoxes.php:30) | J70 |
| pro | product_cat_add_form_fields (Admin/MetaBoxes.php:31) | PHPUnit (T002); the browser does not walk this |
| pro | wc_min_max_quantities_override_settings_bottom (Admin/MetaBoxes.php:32) | J39 in the pro state draws the panel; the save is PHPUnit (T002) |
| pro | wc_min_max_quantities_after_override_settings (Admin/MetaBoxes.php:33) | J39 in the pro state draws the panel; the save is PHPUnit (T002) |
| pro | woocommerce_product_after_variable_attributes (Admin/MetaBoxes.php:34) | J71 |
