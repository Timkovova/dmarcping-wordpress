# DMARCPing Monitor — WordPress & WooCommerce Plugin

Official lightweight WordPress & WooCommerce plugin for [DMARCPing](https://dmarcping.com/monitoring/woocommerce) — audit your website's HTTP uptime, TTFB speed, SSL certificate expiry, DMARC & SPF email deliverability, `robots.txt` indexing, XML Sitemap, and WooCommerce Google Merchant / Meta / YML product XML feeds right inside `wp-admin` (`Tools → DMARCPing Audit`), with 1-click setup for 24/7 Telegram, WhatsApp, Push, Slack, Discord & Email alerts.

## Download & Install (30 Seconds)

1. Download the ready-to-install plugin ZIP: **[https://dmarcping.com/downloads/dmarcping-monitor.zip](https://dmarcping.com/downloads/dmarcping-monitor.zip)** (or from [GitHub Releases](https://github.com/Timkovova/dmarcping-wordpress/releases)).
2. In WordPress Admin, open **Plugins → Add New → Upload Plugin**, select `dmarcping-monitor.zip`, and click **Install Now → Activate**.
3. Open **Tools → DMARCPing Audit** and click **Run Live Audit via DMARCPing** (zero API key required!).

## Features

- **Zero Storefront Overhead** — 0 frontend scripts, 0 frontend queries, 0 automatic background calls.
- **WooCommerce & SEO Ready** — Validates `/wp-sitemap.xml` (or Yoast / Rank Math sitemaps) and any WooCommerce Google Merchant / Meta Catalog / YML product XML feed URL.
- **WordPress.org Guidelines Compliant** — Strict capability & nonce checks, `wp_remote_post`, full output escaping, explicit `External services` disclosure, and clean `uninstall.php`.

## License

GPLv2 or later (`https://www.gnu.org/licenses/gpl-2.0.html`)
