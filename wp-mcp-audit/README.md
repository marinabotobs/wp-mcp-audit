# WP MCP Audit - WordPress Plugin

WordPress plugin that exposes REST API endpoints for remote site diagnostics and fixes. Designed for WordPress/WooCommerce support teams who need to audit client sites without SSH access.

## Requirements

- PHP 7.4+
- WordPress 5.8+
- HTTPS (required for Application Passwords)

## Installation

1. Upload the `wp-mcp-audit` directory to `wp-content/plugins/`
2. Activate the plugin in **Plugins > Installed Plugins**
3. Go to **Users > Profile** and create an Application Password

On activation the plugin:
- Creates the `{prefix}mcp_audit_log` database table
- Registers custom capabilities (`wp_mcp_audit_read`, `wp_mcp_audit_fix_safe`, `wp_mcp_audit_fix_risky`, `wp_mcp_audit_manage`)
- Grants all capabilities to the Administrator role
- Creates an "Auditor" role with `read` and `fix_safe` permissions
- Schedules daily audit log cleanup via WP-Cron

## REST API

All endpoints are under the `wp-mcp-audit/v1` namespace. Authentication is via WordPress Application Passwords (Basic Auth) or custom API keys (`X-WP-Audit-Key` header).

### Diagnostics

```
GET /wp-json/wp-mcp-audit/v1/diagnostics
GET /wp-json/wp-mcp-audit/v1/diagnostics/summary
GET /wp-json/wp-mcp-audit/v1/diagnostics/{category}
GET /wp-json/wp-mcp-audit/v1/diagnostics/{category}/{check_id}
```

Requires `wp_mcp_audit_read` capability.

**Categories:** `core`, `plugins`, `themes`, `php`, `database`, `server`, `security`, `woocommerce`, `performance`

### Fixes

```
GET  /wp-json/wp-mcp-audit/v1/fixes
POST /wp-json/wp-mcp-audit/v1/fixes/{fix_id}/preview
POST /wp-json/wp-mcp-audit/v1/fixes/{fix_id}/apply
POST /wp-json/wp-mcp-audit/v1/fixes/{fix_id}/rollback
```

Listing and preview require `wp_mcp_audit_fix_safe`. Applying risky fixes requires `wp_mcp_audit_fix_risky`.

### Site Info

```
GET /wp-json/wp-mcp-audit/v1/site-info
GET /wp-json/wp-mcp-audit/v1/site-info/environment
```

Requires `wp_mcp_audit_read` capability.

## Check Response Format

Every diagnostic check returns a standardized array:

```php
[
    'id'          => 'wp-version',        // Unique check identifier
    'category'    => 'core',              // Category slug
    'label'       => 'WordPress Version', // Human-readable label
    'status'      => 'warning',           // good | warning | critical | info
    'severity'    => 7,                   // 1 (low) to 10 (critical)
    'description' => 'WordPress 6.4 is installed but 6.7 is available.',
    'details'     => [                    // Check-specific details
        'current' => '6.4.3',
        'latest'  => '6.7.1',
    ],
    'fix'         => [                    // Related fix, if available
        'id'   => 'manual-update',
        'type' => 'manual',
    ],
    'timestamp'   => '2026-02-08T12:00:00+00:00',
]
```

## Diagnostic Checks (48)

### Core (6)
| Check | ID | Description |
|-------|----|-------------|
| WordPress Version | `wp-version` | Compares installed vs latest WP version |
| Pending Updates | `updates` | Checks for pending core, plugin, and theme updates |
| WP-Cron Health | `cron` | Verifies wp-cron is running, checks for stuck/overdue events |
| Debug Settings | `debug` | Audits WP_DEBUG, WP_DEBUG_LOG, WP_DEBUG_DISPLAY |
| Constants | `constants` | Reviews important wp-config.php constants |
| Filesystem | `filesystem` | Checks filesystem method and key directory permissions |

### Plugins (5)
| Check | ID | Description |
|-------|----|-------------|
| Plugin Conflicts | `conflicts` | Detects known plugin conflicts |
| Plugin Versions | `versions` | Compares plugin versions vs latest available |
| Vulnerabilities | `vulnerabilities` | Checks against known vulnerability patterns |
| Known Conflicts | `known-conflicts` | Database of known plugin conflict pairs |
| Inactive Plugins | `inactive` | Lists inactive plugins (security risk) |

### Themes (3)
| Check | ID | Description |
|-------|----|-------------|
| Theme Compatibility | `compatibility` | Theme/WP version compatibility |
| Parent Theme | `parent-theme` | Child theme parent exists and is compatible |
| Modifications | `modifications` | Detects direct theme file edits |

### PHP (5)
| Check | ID | Description |
|-------|----|-------------|
| PHP Version | `version` | PHP version vs recommended minimum |
| Error Reporting | `errors` | PHP error reporting configuration |
| Extensions | `extensions` | Required/recommended PHP extensions |
| Limits | `limits` | memory_limit, max_execution_time, upload sizes |
| Error Log | `error-log` | Parses recent PHP error log entries |

### Database (5)
| Check | ID | Description |
|-------|----|-------------|
| Table Integrity | `integrity` | Database table structure validation |
| Database Size | `size` | Database and per-table sizes, identifies bloat |
| Orphaned Data | `orphaned-data` | Finds orphaned postmeta, usermeta, options |
| Autoload Options | `autoload` | Large autoloaded options slowing page loads |
| Table Engine | `table-engine` | Verifies InnoDB vs MyISAM usage |

### Server (5)
| Check | ID | Description |
|-------|----|-------------|
| Environment | `environment` | Web server type, version, and modules |
| SSL Certificate | `ssl` | SSL validity and mixed content detection |
| .htaccess | `htaccess` | .htaccess rules and potential issues |
| Disk Space | `disk-space` | Available disk space |
| Memory | `memory` | Server memory usage |

### Security (6)
| Check | ID | Description |
|-------|----|-------------|
| File Permissions | `permissions` | wp-config.php, uploads, and key file permissions |
| User Enumeration | `enumeration` | Protection against user enumeration |
| XML-RPC | `xml-rpc` | XML-RPC status (attack surface) |
| Login Security | `login` | Login attempt limits, 2FA detection |
| Auth Salts | `salts` | Authentication key/salt freshness |
| wp-config Security | `wp-config` | wp-config.php security best practices |

### WooCommerce (8)
| Check | ID | Description |
|-------|----|-------------|
| WC Status | `status` | WooCommerce status page data |
| Template Overrides | `templates` | Overridden template compatibility |
| Payment Gateways | `gateways` | Payment gateway configuration |
| Shipping | `shipping` | Shipping zones and methods |
| REST API | `api` | WooCommerce REST API and webhooks |
| Database | `db` | WC database version and pending updates |
| Action Scheduler | `scheduler` | Action Scheduler health |
| Logs | `logs` | Recent WooCommerce error logs |

### Performance (5)
| Check | ID | Description |
|-------|----|-------------|
| Object Cache | `object-cache` | Object cache backend detection (Redis, Memcached) |
| Page Cache | `page-cache` | Page caching detection |
| Enqueued Assets | `assets` | Script/style count, render-blocking detection |
| Database Queries | `queries` | Slow/excessive query detection |
| Transients | `transients` | Expired/bloated transient cleanup |

## Fixes (12)

### Auto-fix (safe, reversible)
| Fix | ID | Description |
|-----|----|-------------|
| Flush Cache | `flush-cache` | Flushes object cache, rewrite rules |
| Toggle Plugin | `toggle-plugin` | Activates/deactivates a plugin |
| Update Option | `update-option` | Safely updates a WP option |
| Optimize Tables | `optimize-tables` | Runs OPTIMIZE TABLE on DB tables |
| Clean Transients | `clean-transients` | Deletes expired transients |
| Reschedule Cron | `reschedule-cron` | Fixes stuck/overdue cron events |
| WC Recount | `wc-recount` | Recounts WooCommerce terms/order stats |
| WC Clear Sessions | `wc-clear-sessions` | Clears expired WC sessions |

### Manual (instructions only)
| Fix | ID | Description |
|-----|----|-------------|
| Manual Update | `manual-update` | Step-by-step core/plugin/theme update instructions |
| Manual Server | `manual-server` | PHP upgrade, permissions, SSL instructions |

### Risky (requires `confirm: true`)
| Fix | ID | Description |
|-----|----|-------------|
| Delete Inactive Plugins | `delete-inactive-plugins` | Deletes inactive plugin files |
| Delete Orphaned Tables | `delete-orphaned-tables` | Deletes orphaned DB tables |

All auto-fixes store backup data in `wp_options` with prefix `_wp_mcp_audit_backup_`. Backups auto-expire after 24 hours.

## Security Features

### API Key Manager

Generate custom API keys in **Tools > API Keys**. Keys are:
- Prefixed with `wmca_` for identification
- Stored hashed via `wp_hash_password()` (never stored in plaintext)
- Shown to the user exactly once on creation
- Scoped with granular permissions: `read`, `fix_safe`, `fix_risky`, `manage`

### Rate Limiter

Per-key/IP transient-based rate limiting:
- 60 reads per minute (configurable)
- 10 writes per minute (configurable)
- Returns HTTP 429 with `Retry-After` header when exceeded

### Audit Logger

All REST API access is recorded in `{prefix}mcp_audit_log`:
- Timestamp, user ID, API key label
- Endpoint, method, IP address, request params, response status
- Auto-cleanup of entries older than 30 days (configurable)

## Admin Pages

Under **Tools** in WordPress admin:

- **WP MCP Audit** - General settings, rate limit configuration, log retention
- **API Keys** - Create, view, and revoke API keys

## Architecture

```
wp-mcp-audit.php          Bootstrap, constants, activation hooks
  |
includes/
  class-autoloader.php     PSR-4 autoloader (no Composer dependency)
  class-plugin.php         Singleton, route registration, lifecycle hooks
  |
src/
  Api/                     REST controllers extending WP_REST_Controller
  Checks/                  Interface -> Abstract -> 48 concrete check classes
  Fixes/                   Interface -> Abstract -> 12 concrete fix classes
  Registry/                Check & fix auto-discovery and lookup
  Security/                API keys, rate limiting, audit logging
  Admin/                   WordPress Settings API pages
  Abilities/               Custom capabilities and Auditor role
```

The plugin uses a PSR-4 autoloader that maps the `WpMcpAudit` namespace to `src/`. No Composer is required on client sites.

## Uninstall

When deleted through WordPress admin, `uninstall.php`:
- Drops the `{prefix}mcp_audit_log` table
- Deletes all `_wp_mcp_audit_*` options
- Removes the Auditor role
- Removes custom capabilities from all roles
