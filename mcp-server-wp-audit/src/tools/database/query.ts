import { z } from 'zod';
import type { SitesConfig } from '../../config/types.js';
import { getSite } from '../../config/sites.js';
import { WpAuditClient } from '../../client/wp-audit-client.js';

export const name = 'db_query';

export const description =
  'Run a read-only SQL query (SELECT, SHOW, DESCRIBE, EXPLAIN) against the WordPress database. Results are limited to 500 rows. Use this to investigate data, debug issues, or explore the database schema. Requires wp_mcp_audit_manage permission.';

export const inputSchema = z.object({
  site_id: z.string().describe('The site identifier from your sites config'),
  sql: z
    .string()
    .describe(
      'The SQL query to execute. Only SELECT, SHOW, DESCRIBE, and EXPLAIN are allowed.',
    ),
});

export type Input = z.infer<typeof inputSchema>;

export async function handler(input: Input, config: SitesConfig) {
  const site = getSite(config, input.site_id);
  const client = new WpAuditClient(site);

  const result = await client.runQuery(input.sql);

  return {
    content: [
      {
        type: 'text' as const,
        text: JSON.stringify(
          {
            site_id: input.site_id,
            query: result.query,
            row_count: result.row_count,
            elapsed_sec: result.elapsed_sec,
            rows: result.rows,
          },
          null,
          2,
        ),
      },
    ],
  };
}
