import { z } from 'zod';
import type { SitesConfig } from '../../config/types.js';
import { getSite } from '../../config/sites.js';
import { WpAuditClient } from '../../client/wp-audit-client.js';

export const name = 'rollback_file';

export const description =
  'Restore a plugin or theme file to its previous version using a backup ID from a prior write_file or patch_file operation. Backups expire after 24 hours.';

export const inputSchema = z.object({
  site_id: z.string().describe('The site identifier from your sites config'),
  backup_id: z
    .string()
    .describe(
      'The backup ID returned by a previous write_file or patch_file operation',
    ),
});

export type Input = z.infer<typeof inputSchema>;

export async function handler(input: Input, config: SitesConfig) {
  const site = getSite(config, input.site_id);
  const client = new WpAuditClient(site);

  const result = await client.rollbackFile(input.backup_id);

  return {
    content: [
      {
        type: 'text' as const,
        text: JSON.stringify(
          {
            site_id: input.site_id,
            ...result,
            message: `File restored successfully: ${result.type}/${result.slug}/${result.file} (${result.size} bytes)`,
          },
          null,
          2,
        ),
      },
    ],
  };
}
