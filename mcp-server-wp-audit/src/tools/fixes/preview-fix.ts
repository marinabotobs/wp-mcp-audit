import { z } from 'zod';
import type { SitesConfig } from '../../config/types.js';
import { getSite } from '../../config/sites.js';
import { WpAuditClient } from '../../client/wp-audit-client.js';

export const name = 'preview_fix';

export const description =
  'Preview what a fix would change before applying it. Shows a dry-run of the fix including affected settings and estimated impact.';

export const inputSchema = z.object({
  site_id: z.string().describe('The site identifier from your sites config'),
  fix_id: z.string().describe('The fix identifier to preview'),
});

export type Input = z.infer<typeof inputSchema>;

export async function handler(input: Input, config: SitesConfig) {
  const site = getSite(config, input.site_id);
  const client = new WpAuditClient(site);
  const preview = await client.previewFix(input.fix_id);

  return {
    content: [
      {
        type: 'text' as const,
        text: JSON.stringify(
          {
            site_id: input.site_id,
            preview,
          },
          null,
          2,
        ),
      },
    ],
  };
}
