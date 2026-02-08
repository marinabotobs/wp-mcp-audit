=== WP MCP Audit ===
Contributors: wpmcpaudit
Tags: security, audit, mcp, performance, diagnostics
Requires at least: 5.8
Tested up to: 6.7
Stable tag: 1.0.0
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Security and performance auditing for WordPress via MCP (Model Context Protocol).

== Description ==

WP MCP Audit provides a comprehensive REST API for running security and performance diagnostics on your WordPress site. Designed for use with MCP-compatible AI clients, it exposes structured audit data and automated fixes through a clean JSON API.

**Features:**

* Security checks: file permissions, user enumeration, login security, and more
* Performance diagnostics: caching, database optimization, asset loading
* Plugin and theme vulnerability scanning
* Automated and manual fix recommendations
* Backup and rollback support for applied fixes
* Role-based access control with custom capabilities

== Installation ==

1. Upload the `wp-mcp-audit` folder to the `/wp-content/plugins/` directory.
2. Activate the plugin through the 'Plugins' menu in WordPress.
3. Access the REST API at `/wp-json/wp-mcp-audit/v1/`.

== Frequently Asked Questions ==

= What permissions are required? =

The plugin creates custom capabilities: `wp_mcp_audit_read`, `wp_mcp_audit_fix_safe`, `wp_mcp_audit_fix_risky`, and `wp_mcp_audit_manage`. Administrators receive all capabilities on activation. A custom "Auditor" role is also created.

= Does this work without Composer? =

Yes. The plugin includes its own PSR-4 autoloader and does not require Composer on production sites.

== Changelog ==

= 1.0.0 =
* Initial release.
