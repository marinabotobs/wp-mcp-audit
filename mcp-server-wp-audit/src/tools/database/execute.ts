import { z } from 'zod';
import type { SitesConfig } from '../../config/types.js';
import { getSite } from '../../config/sites.js';
import { WpAuditClient } from '../../client/wp-audit-client.js';

export const name = 'db_execute';

export const description =
  'Execute a write SQL query (INSERT, UPDATE, DELETE, REPLACE) against the WordPress database. DDL operations (DROP, ALTER, CREATE, TRUNCATE) are blocked. Requires confirm=true and wp_mcp_audit_fix_risky permission. Use with caution.';

export const inputSchema = z.object({
  site_id: z.string().describe('The site identifier from your sites config'),
  sql: z
    .string()
    .describe(
      'The SQL query to execute. Only INSERT, UPDATE, DELETE, and REPLACE are allowed.',
    ),
  confirm: z
    .boolean()
    .optional()
    .default(false)
    .describe('Must be true to execute the query. Safety confirmation.'),
});

export type Input = z.infer<typeof inputSchema>;

export async function handler(input: Input, config: SitesConfig) {
  const site = getSite(config, input.site_id);
  const client = new WpAuditClient(site);

  const result = await client.executeQuery(input.sql, input.confirm);

  return {
    content: [
      {
        type: 'text' as const,
        text: JSON.stringify(
          {
            site_id: input.site_id,
            query: result.query,
            affected_rows: result.affected_rows,
            elapsed_sec: result.elapsed_sec,
          },
          null,
          2,
        ),
      },
    ],
  };
}
