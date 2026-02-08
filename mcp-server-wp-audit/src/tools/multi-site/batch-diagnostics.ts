import { z } from 'zod';
import type { SitesConfig } from '../../config/types.js';
import { getSite } from '../../config/sites.js';
import { WpAuditClient } from '../../client/wp-audit-client.js';

export const name = 'batch_diagnostics';

export const description =
  'Run diagnostics across multiple WordPress sites in parallel. Optionally filter by category. Returns results from all sites.';

export const inputSchema = z.object({
  site_ids: z
    .array(z.string())
    .optional()
    .describe('Site IDs to include. If omitted, runs on all configured sites.'),
  category: z
    .string()
    .optional()
    .describe('Optional category filter (e.g., security, performance)'),
});

export type Input = z.infer<typeof inputSchema>;

export async function handler(input: Input, config: SitesConfig) {
  const siteIds = input.site_ids ?? config.sites.map((s) => s.id);

  const results = await Promise.allSettled(
    siteIds.map(async (siteId) => {
      const site = getSite(config, siteId);
      const client = new WpAuditClient(site);

      if (input.category) {
        const checks = await client.getDiagnosticsCategory(input.category);
        return { site_id: siteId, label: site.label, category: input.category, checks };
      }

      const summary = await client.getSummary();
      return { site_id: siteId, label: site.label, summary };
    }),
  );

  const output = results.map((r, i) => {
    if (r.status === 'fulfilled') {
      return r.value;
    }
    return {
      site_id: siteIds[i],
      error: (r.reason as Error).message,
    };
  });

  return {
    content: [
      {
        type: 'text' as const,
        text: JSON.stringify(
          {
            total_sites: siteIds.length,
            category_filter: input.category ?? 'all',
            results: output,
          },
          null,
          2,
        ),
      },
    ],
  };
}
