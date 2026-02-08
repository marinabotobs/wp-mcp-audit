import { z } from 'zod';
import type { SitesConfig } from '../../config/types.js';
import { getSite } from '../../config/sites.js';
import { WpAuditClient } from '../../client/wp-audit-client.js';

export const name = 'write_file';

export const description =
  'Write new contents to a plugin or theme file. Automatically creates a backup of the original file that can be restored with rollback_file. Use this for full file replacements. For targeted edits, prefer patch_file instead. Requires wp_mcp_audit_fix_risky permission.';

export const inputSchema = z.object({
  site_id: z.string().describe('The site identifier from your sites config'),
  type: z
    .enum(['plugin', 'theme'])
    .describe("Whether the file is in a plugin or theme directory"),
  slug: z.string().describe('Plugin or theme slug (directory name)'),
  file: z
    .string()
    .describe('Relative file path within the plugin/theme directory'),
  content: z.string().describe('The new file contents to write'),
});

export type Input = z.infer<typeof inputSchema>;

export async function handler(input: Input, config: SitesConfig) {
  const site = getSite(config, input.site_id);
  const client = new WpAuditClient(site);

  const result = await client.writeFile(
    input.type,
    input.slug,
    input.file,
    input.content,
  );

  return {
    content: [
      {
        type: 'text' as const,
        text: JSON.stringify(
          {
            site_id: input.site_id,
            ...result,
            message: result.backup_id
              ? `File written successfully. Backup ID: ${result.backup_id} (use rollback_file to restore within 24 hours)`
              : 'New file created successfully (no backup needed for new files).',
          },
          null,
          2,
        ),
      },
    ],
  };
}
