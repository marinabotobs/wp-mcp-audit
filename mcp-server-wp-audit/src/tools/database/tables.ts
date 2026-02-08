import { z } from 'zod';
import type { SitesConfig } from '../../config/types.js';
import { getSite } from '../../config/sites.js';
import { WpAuditClient } from '../../client/wp-audit-client.js';

export const name = 'db_tables';

export const description =
  'List all database tables with their sizes, row counts, engines, and collation. Identifies which tables belong to WordPress (by prefix). Use this to get an overview of database structure and identify bloated tables.';

export const inputSchema = z.object({
  site_id: z.string().describe('The site identifier from your sites config'),
  table: z
    .string()
    .optional()
    .describe(
      'If provided, shows the detailed schema (columns, indexes) for this specific table instead of listing all tables.',
    ),
});

export type Input = z.infer<typeof inputSchema>;

export async function handler(input: Input, config: SitesConfig) {
  const site = getSite(config, input.site_id);
  const client = new WpAuditClient(site);

  if (input.table) {
    const schema = await client.getTableSchema(input.table);
    return {
      content: [
        {
          type: 'text' as const,
          text: JSON.stringify(
            { site_id: input.site_id, ...schema },
            null,
            2,
          ),
        },
      ],
    };
  }

  const result = await client.listTables();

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
