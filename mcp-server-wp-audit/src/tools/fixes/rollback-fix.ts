import { z } from 'zod';
import type { SitesConfig } from '../../config/types.js';
import { getSite } from '../../config/sites.js';
import { WpAuditClient } from '../../client/wp-audit-client.js';

export const name = 'rollback_fix';

export const description =
  'Rollback a previously applied fix using the backup_id returned when the fix was applied.';

export const inputSchema = z.object({
  site_id: z.string().describe('The site identifier from your sites config'),
  fix_id: z.string().describe('The fix identifier to rollback'),
  backup_id: z.string().describe('The backup ID from the original fix application'),
});

export type Input = z.infer<typeof inputSchema>;

export async function handler(input: Input, config: SitesConfig) {
  const site = getSite(config, input.site_id);
  const client = new WpAuditClient(site);
  const result = await client.rollbackFix(input.fix_id, input.backup_id);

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
