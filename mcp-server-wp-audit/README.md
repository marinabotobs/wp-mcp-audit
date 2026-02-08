# mcp-server-wp-audit

MCP (Model Context Protocol) server for remote WordPress site auditing. Connects to the [WP MCP Audit plugin](../wp-mcp-audit/) REST API and exposes 30 tools for AI clients like Claude Desktop and Cursor. Read plugin/theme source code, run database queries, apply code-level patches, and run diagnostics -- all conversationally.

## Requirements

- Node.js 18+
- One or more WordPress sites with the WP MCP Audit plugin installed

## Installation

### From npm (recommended)

```json
{
  "mcpServers": {
    "wp-audit": {
      "command": "npx",
      "args": ["-y", "mcp-server-wp-audit"],
      "env": {
        "WP_AUDIT_SITES_CONFIG": "~/.wp-audit/sites.json"
      }
    }
  }
}
```

### From source

```bash
git clone <repo-url>
cd mcp-server-wp-audit
npm install
npm run build
```

Then in your AI client config:

```json
{
  "mcpServers": {
    "wp-audit": {
      "command": "node",
      "args": ["/absolute/path/to/mcp-server-wp-audit/dist/bin/wp-audit-mcp.js"],
      "env": {
        "WP_AUDIT_SITES_CONFIG": "~/.wp-audit/sites.json"
      }
    }
  }
}
```

## Configuration

### Sites Config

Create `~/.wp-audit/sites.json` (or set `WP_AUDIT_SITES_CONFIG` to a custom path):

```json
{
  "sites": [
    {
      "id": "client-acme",
      "label": "ACME Corp Website",
      "url": "https://acme.example.com",
      "username": "audit-user",
      "application_password": "xxxx xxxx xxxx xxxx",
      "api_key": "wmca_optional_custom_key",
      "features": ["woocommerce"]
    }
  ]
}
```

| Field | Required | Description |
|-------|----------|-------------|
| `id` | Yes | Unique identifier used in tool calls |
| `label` | No | Human-readable site name |
| `url` | Yes | WordPress site URL (HTTPS) |
| `username` | Yes | WordPress username |
| `application_password` | Yes | WordPress Application Password |
| `api_key` | No | Custom API key (sent via `X-WP-Audit-Key` header) |
| `features` | No | Feature flags (e.g., `["woocommerce"]`) |

### Environment Variables

| Variable | Default | Description |
|----------|---------|-------------|
| `WP_AUDIT_SITES_CONFIG` | `~/.wp-audit/sites.json` | Path to sites config file |

## Tools (30)

### Diagnostics

| Tool | Input | Description |
|------|-------|-------------|
| `run_diagnostics` | `{ site_id }` | Run all 48 checks, return full report |
| `run_category_diagnostics` | `{ site_id, category }` | Run checks for a specific category |
| `diagnostics_summary` | `{ site_id }` | Get counts by severity (good/warning/critical/info) |
| `compare_diagnostics` | `{ site_id_a, site_id_b, category? }` | Side-by-side comparison of two sites |
| `check_plugin_conflicts` | `{ site_id }` | Check for known plugin conflicts |

### Fixes

| Tool | Input | Description |
|------|-------|-------------|
| `list_fixes` | `{ site_id }` | List available fixes for current issues |
| `preview_fix` | `{ site_id, fix_id }` | Dry-run showing what a fix would change |
| `apply_fix` | `{ site_id, fix_id, confirm? }` | Apply a fix. Set `confirm: true` for risky fixes |
| `rollback_fix` | `{ site_id, fix_id, backup_id }` | Rollback a previously applied fix |

### Site Info

| Tool | Input | Description |
|------|-------|-------------|
| `site_info` | `{ site_id }` | WP version, plugins, theme, user count |
| `environment_info` | `{ site_id }` | PHP, MySQL, web server, memory, OS |
| `check_recommended_settings` | `{ site_id }` | Compare site config against best practices |

### File Access

| Tool | Input | Description |
|------|-------|-------------|
| `list_plugin_files` | `{ site_id, slug? }` | List installed plugins, or browse files within a plugin |
| `list_theme_files` | `{ site_id, slug? }` | List installed themes, or browse files within a theme |
| `read_file` | `{ site_id, type, slug, file }` | Read the source code of a plugin/theme file (max 1 MB) |
| `write_file` | `{ site_id, type, slug, file, content }` | Write new contents to a file (auto-backup for rollback) |
| `patch_file` | `{ site_id, type, slug, file, search, replace }` | Search-and-replace in a file (auto-backup, safest edit method) |
| `rollback_file` | `{ site_id, backup_id }` | Restore a file from backup (backups expire after 24h) |

### Database

| Tool | Input | Description |
|------|-------|-------------|
| `db_query` | `{ site_id, sql }` | Run read-only SQL (SELECT/SHOW/DESCRIBE/EXPLAIN), max 500 rows |
| `db_execute` | `{ site_id, sql, confirm }` | Run write SQL (INSERT/UPDATE/DELETE). DDL blocked. Requires `confirm: true` |
| `db_tables` | `{ site_id, table? }` | List all tables with sizes and row counts, or show schema for a specific table |
| `db_table_sample` | `{ site_id, table, limit? }` | Preview sample rows from a table (default 20, max 500) |
| `db_options` | `{ site_id, names?, search?, limit? }` | Read specific WP options by name, or search options by name pattern |

### Multi-Site

| Tool | Input | Description |
|------|-------|-------------|
| `list_sites` | `{}` | List all configured sites |
| `add_site` | `{ id, url, username, application_password, ... }` | Add a new site to config |
| `batch_diagnostics` | `{ site_ids?, category? }` | Run diagnostics across multiple sites |

### WooCommerce

| Tool | Input | Description |
|------|-------|-------------|
| `wc_health` | `{ site_id }` | WooCommerce-specific health summary |
| `wc_order_issues` | `{ site_id }` | Check for order-related problems |

### Reporting

| Tool | Input | Description |
|------|-------|-------------|
| `generate_report` | `{ site_id, format? }` | Generate formatted audit report (text or markdown) |
| `export_report` | `{ site_id, format, path? }` | Export report to file (JSON or markdown) |

## Resources

The server exposes two MCP resources:

| URI | Description |
|-----|-------------|
| `wp-audit://resources/known-conflicts` | Database of known WordPress plugin conflicts |
| `wp-audit://resources/recommended-settings` | Recommended WordPress/server settings |

## Prompts

| Prompt | Arguments | Description |
|--------|-----------|-------------|
| `audit_workflow` | `site_id` (required), `focus` (optional) | Guided 7-step audit workflow: site overview, diagnostics, summary, analysis, fix review, recommendations, report |

Focus areas: `security`, `performance`, `updates`, `all` (default)

## Usage Examples

Once configured in Claude Desktop:

**Full site audit:**
> "Run a complete diagnostic on client-acme and summarize the critical issues"

**Category-specific check:**
> "Check the security status of client-acme"

**Apply a fix:**
> "Clean up expired transients on client-acme"

**Compare sites:**
> "Compare the performance diagnostics between client-acme and client-beta"

**Batch audit:**
> "Run diagnostics on all my sites and show me which ones have critical issues"

**WooCommerce health:**
> "Check the WooCommerce health on client-acme, are there any payment gateway issues?"

**Read plugin source code:**
> "Show me the main file of the woocommerce plugin on client-acme"

**Fix a plugin file:**
> "Read the functions.php in the child theme on client-acme and fix the broken add_filter call"

**Database investigation:**
> "Show me the largest tables on client-acme and check for bloated autoload options"

**Run a query:**
> "Query the wp_postmeta table on client-acme for orphaned rows where the post_id doesn't exist"

**Search options:**
> "Search for all options containing 'cache' on client-acme"

## Development

```bash
npm install          # Install dependencies
npm run build        # Compile TypeScript to dist/
npm run dev          # Watch mode for development
npm start            # Run the server directly
```

### Project Structure

```
bin/
  wp-audit-mcp.ts              CLI entry point (npx-runnable)
src/
  index.ts                     Server init, tool/resource/prompt registration
  config/
    types.ts                   TypeScript interfaces (SiteConfig, DiagnosticResult, etc.)
    sites.ts                   Config file loading, validation, site lookup
  client/
    wp-audit-client.ts         HTTP client for WP MCP Audit REST API
    auth.ts                    Basic Auth and API key header helpers
  tools/
    diagnostics/               5 diagnostic tools
    fixes/                     4 fix tools
    site-info/                 3 site info tools
    files/                     6 file access tools
    database/                  5 database tools
    multi-site/                3 multi-site tools
    woocommerce/               2 WooCommerce tools
    reporting/                 2 reporting tools
  resources/
    known-conflicts.json       Known plugin conflict pairs
    recommended-settings.json  Recommended WP/PHP/DB settings
  prompts/
    audit-workflow.ts          Guided audit workflow prompt
```

### Adding a New Tool

1. Create a new file in the appropriate `src/tools/` subdirectory
2. Export `name`, `description`, `inputSchema` (zod), and `handler`
3. Import and add to the `tools` array in `src/index.ts`
4. Run `npm run build`

```typescript
import { z } from 'zod';
import type { SitesConfig } from '../../config/types.js';
import { getSite } from '../../config/sites.js';
import { WpAuditClient } from '../../client/wp-audit-client.js';

export const name = 'my_new_tool';
export const description = 'Description of what this tool does';

export const inputSchema = z.object({
  site_id: z.string().describe('The site identifier'),
});

export type Input = z.infer<typeof inputSchema>;

export async function handler(input: Input, config: SitesConfig) {
  const site = getSite(config, input.site_id);
  const client = new WpAuditClient(site);

  // Call the REST API and return results
  const data = await client.getSiteInfo();

  return {
    content: [{ type: 'text' as const, text: JSON.stringify(data, null, 2) }],
  };
}
```

## License

MIT
