import { z } from 'zod';
import type { SitesConfig } from '../../config/types.js';
import { getSite } from '../../config/sites.js';
import { WpAuditClient } from '../../client/wp-audit-client.js';

export const name = 'apply_fix';

export const description =
  'Apply a fix to resolve an issue on a WordPress site. High-risk fixes require confirm=true. Returns a backup_id that can be used to rollback.';

export const inputSchema = z.object({
  site_id: z.string().describe('The site identifier from your sites config'),
  fix_id: z.string().describe('The fix identifier to apply'),
  confirm: z
    .boolean()
    .optional()
    .describe('Set to true to confirm applying high-risk fixes'),
});

export type Input = z.infer<typeof inputSchema>;

export async function handler(input: Input, config: SitesConfig) {
  const site = getSite(config, input.site_id);
  const client = new WpAuditClient(site);

  const params: Record<string, unknown> = {};
  if (input.confirm !== undefined) {
    params.confirm = input.confirm;
  }

  const result = await client.applyFix(input.fix_id, params);

  return {
    content: [
      {
        type: 'text' as const,
        text: JSON.stringify(
          {
            site_id: input.site_id,
            result,
          },
          null,
          2,
        ),
      },
    ],
  };
}
