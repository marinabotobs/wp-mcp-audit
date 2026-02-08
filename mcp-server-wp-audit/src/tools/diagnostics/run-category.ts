import { z } from 'zod';
import type { SitesConfig } from '../../config/types.js';
import { getSite } from '../../config/sites.js';
import { WpAuditClient } from '../../client/wp-audit-client.js';

export const name = 'run_category_diagnostics';

export const description =
  'Run diagnostic checks for a specific category (e.g., security, performance, updates) on a WordPress site.';

export const inputSchema = z.object({
  site_id: z.string().describe('The site identifier from your sites config'),
  category: z
    .string()
    .describe(
      'The diagnostic category to run (e.g., security, performance, updates, database, plugins)',
    ),
});

export type Input = z.infer<typeof inputSchema>;

export async function handler(input: Input, config: SitesConfig) {
  const site = getSite(config, input.site_id);
  const client = new WpAuditClient(site);
  const { category, total, results } = await client.getDiagnosticsCategory(input.category);

  return {
    content: [
      {
        type: 'text' as const,
        text: JSON.stringify(
          {
            site_id: input.site_id,
            category,
            check_count: total,
            checks: results,
          },
          null,
          2,
        ),
      },
    ],
  };
}
