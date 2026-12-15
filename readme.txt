=== Cokama Stock Ticker ===
Contributors: littlegreenman
Tags: stock ticker, share price, exchange rate, live value, csv
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.2.22
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show one live value, such as a share price or an exchange rate, on your site. Refreshed hourly from a CSV or JSON web address.

== Description ==

Cokama Stock Ticker shows one number on your site: a share price, an exchange rate, a stock level or any value you can point it at. You give it a web address that returns CSV or JSON, choose the number, and the plugin keeps it up to date.

The plugin fetches the address once an hour through WP-Cron. It stores the last good value, so pages never wait on the feed and page caching works as normal.

What you get:

* One value, with a label, a number format (decimals, prefix such as € or $, suffix such as p or %) and thousands separators.
* The change since the previous fetch, with an up or down arrow and your choice of colours.
* A "Last updated" line using your site's time format and time zone.
* A shortcode, a block and an Elementor widget, all rendered on the server.
* Three layouts: Inline, Card and Large figure. Six shared Cokama themes, plus a per-placement theme override.
* A "Find fields" button that lists the numeric fields in a JSON feed, so you do not have to guess the path.
* A CSV picker: choose the column, then the first row, the last row, or a row you match by a column value.
* An optional request header for feeds that need an API key. It is stored encrypted with your WordPress salts and never shown again.
* "Test now" and "Refresh now" buttons. A fetch log keeps the last twenty attempts.
* Last good data if the feed fails. After three failures the value is marked stale, and you get one email. One recovery email follows when it works again.
* No JavaScript on the front end.

= Where the numbers come from =

The plugin fetches only the web address you enter. It does not contact Cokama or any other service. Tests use local fixture files.

= Market data =

Share prices and other market data usually come with the data provider's terms (delays, attribution, display rules, fees). Meeting those terms is your responsibility. Cokama Stock Ticker only shows the value you point it at.

= A faster ticker =

Cokama Stock Ticker updates once an hour. If you need several values, a scrolling bar or updates every minute, that is a separate add-on from Cokama.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/`, or install it from Plugins > Add New.
2. Activate the plugin.
3. Open Cokama Tools > Stock Ticker.
4. Enter the label, the https web address, the format and the number format.
5. Press Test now, then Save.
6. Add `[cokama_ticker]` to a page, or use the Cokama Stock Ticker block or Elementor widget.

== Frequently Asked Questions ==

= Where do I get a share price feed? =

From your stock exchange, your investor-relations provider, or a market-data API. Any of them can give you a web address that returns CSV or JSON. Check their terms before you display the value.

= Why does it update once an hour? =

WP-Cron runs the fetch once an hour. That suits prices you show as a reference, and it keeps the plugin small and your site fast. A faster refresh is part of the separate Cokama add-on.

= Do cached pages show old values? =

Yes. A cached page shows the value from when the page was cached. That is normal, and it is why every ticker shows the "Last updated" time.

= Can I show several values? =

The free plugin shows one value per site. Several values, a ticker bar and a table of many values are part of the separate Cokama add-on.

= What happens when the feed fails? =

The last good value stays on the page. After three failures in a row it is marked stale, and you get one email. When the feed answers again you get one recovery email.

= Is my API key safe? =

The header value is encrypted with your WordPress salts before it is stored, and it is never printed on a page or written to the fetch log.

= Can I help with translations? =

Yes. The plugin ships with German, French, Spanish, Italian and Dutch. You can suggest or improve translations on translate.wordpress.org.

== Screenshots ==

1. The first-run screen.
2. The source form with the field finder.
3. A test result.
4. Inline layout (up).
5. Card layout (down).
6. Large figure layout (up).
7. A stale value.
8. The Elementor widget.
9. On a phone.

== Changelog ==

= 1.2.22 =
* Maintenance release.

= 1.2.21 =
* Translation ready, with German, French, Spanish, Italian and Dutch included.
* First release.

== Upgrade Notice ==

= 1.2.22 =
Version 1.2.22.

= 1.2.21 =
First release.
