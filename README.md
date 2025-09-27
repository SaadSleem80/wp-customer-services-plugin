=== CustomerService Plugin ===
Contributors: saadsleem
Tags: customer service, sync, integration
Requires at least: 5.0
Tested up to: 6.5
Stable tag: 1.0.0

== Description ==
This WordPress plugin adds a CustomerService feature to your WordPress site. 
It allows you to manage customer service entries and syncs data with a Laravel application via API.

== Installation ==
1. Create a new WordPress site (if not already done).
2. Copy the plugin folder into `wp-content/plugins/`.
3. Open your WordPress dashboard, go to **Plugins**, and activate the **CustomerService Plugin**.
   - Once activated, a new menu link **CustomerService** will appear in the dashboard.
   - The plugin will automatically create the `customerService` database table.
4. Go to **Settings > CustomerServiceSync** and enter your Laravel URL and API token.
   - You can obtain the token by logging in via the API. In a real-world scenario, the user would get this token from the dashboard or CMS.
5. Test CRUD operations on CustomerService entries.
   - Data will sync with the Laravel app automatically.
   - If something goes wrong with the connection, a cron job will retry posting data every 24 hours with up to 5 attempts.
   - If some data fails to sync, you may need to repeat the steps above.

== Frequently Asked Questions ==

= Does this plugin work with any WordPress version? =
It works with WordPress 5.0 and above.

= What happens if the data fails to sync? =
The plugin has a retry mechanism using a cron job. If data still doesn’t sync, you need to check the API connection or token configuration.

== Changelog ==

= 1.0.0 =
* Initial release with CustomerService feature and Laravel sync integration.

== Upgrade Notice ==
N/A
