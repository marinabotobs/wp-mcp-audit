import { z } from 'zod';
import type { SitesConfig } from '../../config/types.js';
import { getSite } from '../../config/sites.js';
import { WpAuditClient } from '../../client/wp-audit-client.js';

export const name = 'run_diagnostics';

export const description =
  'Run all diagnostic checks on a WordPress site and return the full report with every category and check result.';

export const inputSchema = z.object({
  site_id: z.string().describe('The site identifier from your sites config'),
});

export type Input = z.infer<typeof inputSchema>;

export async function handler(input: Input, config: SitesConfig) {
  const site = getSite(config, input.site_id);
  const client = new WpAuditClient(site);
  const { total, results } = await client.getDiagnostics();

  let critical = 0;
  let warning = 0;

  for (const check of results) {
    if (check.status === 'critical') critical++;
    if (check.status === 'warning') warning++;
  }

  return {
    content: [
      {
        type: 'text' as const,
        text: JSON.stringify(
          {
            site_id: input.site_id,
            total_checks: total,
            critical_count: critical,
            warning_count: warning,
            results,
          },
          null,
          2,
        ),
      },
    ],
  };
}
