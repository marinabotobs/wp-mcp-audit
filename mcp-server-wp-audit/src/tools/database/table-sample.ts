import { z } from 'zod';
import type { SitesConfig } from '../../config/types.js';
import { getSite } from '../../config/sites.js';
import { WpAuditClient } from '../../client/wp-audit-client.js';

export const name = 'db_table_sample';

export const description =
  'Preview sample rows from a specific database table. Useful for understanding data structure and spotting issues. Default limit is 20 rows, maximum 500.';

export const inputSchema = z.object({
  site_id: z.string().describe('The site identifier from your sites config'),
  table: z.string().describe('The table name to sample'),
  limit: z
    .number()
    .optional()
    .default(20)
    .describe('Number of rows to return (default 20, max 500)'),
});

export type Input = z.infer<typeof inputSchema>;

export async function handler(input: Input, config: SitesConfig) {
  const site = getSite(config, input.site_id);
  const client = new WpAuditClient(site);

  const result = await client.getTableSample(input.table, input.limit);

  return {
    content: [
      {
        type: 'text' as const,
        text: JSON.stringify(
          { site_id: input.site_id, ...result },
          null,
          2,
        ),
      },
    ],
  };
}
