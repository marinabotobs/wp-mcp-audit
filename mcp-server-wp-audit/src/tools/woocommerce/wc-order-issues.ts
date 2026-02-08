import { z } from 'zod';
import type { SitesConfig } from '../../config/types.js';
import { getSite } from '../../config/sites.js';
import { WpAuditClient } from '../../client/wp-audit-client.js';

export const name = 'wc_order_issues';

export const description =
  'Check for WooCommerce order-related problems including stuck orders, payment failures, and fulfillment issues.';

export const inputSchema = z.object({
  site_id: z.string().describe('The site identifier from your sites config'),
});

export type Input = z.infer<typeof inputSchema>;

export async function handler(input: Input, config: SitesConfig) {
  const site = getSite(config, input.site_id);
  const client = new WpAuditClient(site);
  const issues = await client.getWcOrderIssues();

  return {
    content: [
      {
        type: 'text' as const,
        text: JSON.stringify(
          {
            site_id: input.site_id,
            total_issues: issues.length,
            issues,
          },
          null,
          2,
        ),
      },
    ],
  };
}
