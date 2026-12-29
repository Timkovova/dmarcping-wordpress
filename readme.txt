=== DMARCPing — Website, SSL, DMARC, Sitemap & WooCommerce Feed Monitor ===
Contributors: timkovova
Tags: uptime, woocommerce, dmarc, sitemap, ssl
Requires at least: 6.0
Tested up to: 6.8
Stable tag: 1.0.0
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Audit your WordPress & WooCommerce uptime, TTFB, SSL, DMARC/SPF, robots.txt, XML sitemap, and product XML feed—plus 1-click 24/7 alerts.

== Description ==

**DMARCPing Monitor** helps WordPress site owners, WooCommerce stores, and digital agencies catch silent technical failures that standard uptime pingers miss:

* **HTTP Uptime & TTFB Speed** — Verify live HTTP status, HTTPS redirects, and Time to First Byte.
* **SSL/TLS Certificate Expiry** — Check exact days remaining before your SSL certificate expires.
* **DMARC & SPF Email Authentication** — Ensure WooCommerce order confirmations and password resets pass Gmail, Yahoo, and Microsoft bulk sender requirements.
* **SEO & robots.txt Block Guard** — Detect accidental `Disallow: /` directives left behind after staging migrations.
* **XML Sitemap & WooCommerce Product Feed Validation** — Validate `/wp-sitemap.xml` (or Yoast / Rank Math sitemaps) and Google Merchant Center / Meta Catalog / YML product XML feeds.
* **Zero Background Overhead** — Runs lightweight external checks **only** when an administrator clicks **Run Live Audit** in `Tools -> DMARCPing Audit`, with optional 1-click setup for 24/7 external monitoring via Telegram, WhatsApp, Browser Push, Slack, Discord, and Email (Free Forever plan included).

== External services ==

This plugin connects to the public **DMARCPing JSON-RPC MCP API** (`https://dmarcping.com/mcp`) **only** when a logged-in site administrator explicitly clicks the **Run Live Audit via DMARCPing** button on `Tools -> DMARCPing Audit`. No requests are ever sent automatically on plugin activation, frontend page views, or background hooks.

* **Service endpoint:** `https://dmarcping.com/mcp`
* **Data sent on manual audit click:** The public domain name, optional public XML Sitemap URL, and optional public WooCommerce XML product feed URL entered on the audit form. No personal user data, admin email addresses, or private database records are transmitted.
* **Service provider:** DMARCPing (`https://dmarcping.com`)
* **Terms of Service:** [https://dmarcping.com/terms](https://dmarcping.com/terms)
* **Privacy Policy:** [https://dmarcping.com/privacy](https://dmarcping.com/privacy)

== Installation ==

1. Upload the `dmarcping-monitor` folder to `/wp-content/plugins/`, or install the `dmarcping-monitor.zip` package via **Plugins -> Add New -> Upload Plugin**.
2. Activate the plugin through the **Plugins** screen in WordPress.
3. Navigate to **Tools -> DMARCPing Audit** and click **Run Live Audit via DMARCPing**.

== Frequently Asked Questions ==

= Does this plugin slow down my WordPress or WooCommerce frontend? =

No. The plugin loads zero scripts, styles, or database queries on your public storefront. It runs strictly inside `wp-admin` when an administrator opens `Tools -> DMARCPing Audit`.

= Do I need an API key to run audits? =

No API key or registration is required to run on-demand domain, SSL, DMARC/SPF, XML sitemap, and WooCommerce XML feed checks. Registration on DMARCPing.com is only needed if you want continuous 24/7 automated background checks and Telegram/WhatsApp/Email alerts.

== Changelog ==

= 1.0.0 =
* Initial public release: on-demand domain health, HTTP/TTFB, SSL expiry, DMARC/SPF, robots.txt, XML sitemap, and WooCommerce product XML feed audit inside WordPress Admin + Dashboard widget.
