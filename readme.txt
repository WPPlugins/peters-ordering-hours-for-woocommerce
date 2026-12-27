=== Peter's Ordering Hours for WooCommerce ===
Contributors: peterstavrou
Tags: woocommerce, opening hours, store hours, restaurant, online ordering
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Requires Plugins: woocommerce
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Set online ordering hours for your WooCommerce store and close ordering on holidays.

== Description ==

Choose when your WooCommerce store accepts online orders. Peter's Ordering Hours for WooCommerce is useful for restaurants, takeaway shops and other businesses that take orders during set hours.

When ordering is closed, customers can still browse your store. A notice tells them ordering is closed and shows the next opening time when one is available. Add-to-cart requests and standard WooCommerce checkout are blocked until ordering opens again.

With Peter's Ordering Hours, you can:

* Set one opening and closing time for each day of the week.
* Close ordering for a full day or leave a day unrestricted.
* Set a closure or different ordering hours for a specific date, such as a public holiday.
* Choose the background and text colours of the closed notice.
* Use your WordPress site timezone for ordering hours.

The plugin requires WooCommerce 9.9 or later. Ordering hours cannot span midnight.

The closed notice requires a theme that supports the WordPress `wp_body_open` hook. Without it, the notice will not appear, but ordering restrictions can still work.

If you use page caching, make sure your cache refreshes when ordering opens or closes. Otherwise, customers may see an outdated notice or buttons.

== Installation ==

1. Install and activate WooCommerce 9.9 or later.
2. Upload and activate Peter's Ordering Hours for WooCommerce.
3. Go to WooCommerce > Ordering Hours.
4. Set your weekly hours and add any custom dates.
5. Enable "Restrict online ordering" and save your changes.

== Frequently Asked Questions ==

= Can customers browse while ordering is closed? =

Yes. Customers can browse products, but add-to-cart requests and the standard WooCommerce checkout are blocked while ordering is closed.

= Can I set holiday hours? =

Yes. Add a custom date to close ordering for the day or set different hours. A custom date overrides the weekly schedule for that date. If a custom date is invalid, the previously saved custom dates are kept.

= What happens if both time fields are blank? =

Ordering is unrestricted for that day unless it is marked closed.

= Which timezone do ordering hours use? =

The hours use the timezone set in WordPress under Settings > General.

== Screenshots ==

1. Set weekly ordering hours, notice colours and custom dates.
2. The notice customers see when online ordering is closed.