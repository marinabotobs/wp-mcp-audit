import { z } from 'zod';
import type { SitesConfig } from '../../config/types.js';
import { getSite } from '../../config/sites.js';
import { WpAuditClient } from '../../client/wp-audit-client.js';

export const name = 'site_info';

export const description =
  'Get WordPress site overview including version, active plugins, theme, user count, post count, and other core settings.';

export const inputSchema = z.object({
  site_id: z.string().describe('The site identifier from your sites config'),
});

export type Input = z.infer<typeof inputSchema>;

export async function handler(input: Input, config: SitesConfig) {
  const site = getSite(config, input.site_id);
  const client = new WpAuditClient(site);
  const info = await client.getSiteInfo();

  return {
    content: [
      {
        type: 'text' as const,
        text: JSON.stringify(
          {
            site_id: input.site_id,
            info,
          },
          null,
          2,
        ),
      },
    ],
  };
}
