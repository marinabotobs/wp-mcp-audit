import { z } from 'zod';
import type { SitesConfig } from '../../config/types.js';
import { getSite } from '../../config/sites.js';
import { WpAuditClient } from '../../client/wp-audit-client.js';

export const name = 'patch_file';

export const description =
  'Apply a search-and-replace patch to a plugin or theme file. Finds the exact search string in the file and replaces it. Automatically creates a backup that can be restored with rollback_file. This is the safest way to make targeted code changes. Returns an error if the search string is not found. Requires wp_mcp_audit_fix_risky permission.';

export const inputSchema = z.object({
  site_id: z.string().describe('The site identifier from your sites config'),
  type: z
    .enum(['plugin', 'theme'])
    .describe("Whether the file is in a plugin or theme directory"),
  slug: z.string().describe('Plugin or theme slug (directory name)'),
  file: z
    .string()
    .describe('Relative file path within the plugin/theme directory'),
  search: z
    .string()
    .describe(
      'The exact string to search for in the file. Must match precisely.',
    ),
  replace: z.string().describe('The string to replace the search string with'),
});

export type Input = z.infer<typeof inputSchema>;

export async function handler(input: Input, config: SitesConfig) {
  const site = getSite(config, input.site_id);
  const client = new WpAuditClient(site);

  const result = await client.patchFile(
    input.type,
    input.slug,
    input.file,
    input.search,
    input.replace,
  );

  return {
    content: [
      {
        type: 'text' as const,
        text: JSON.stringify(
          {
            site_id: input.site_id,
            ...result,
            message: `Patch applied: ${result.replacements} replacement(s) made. Backup ID: ${result.backup_id} (use rollback_file to restore within 24 hours)`,
          },
          null,
          2,
        ),
      },
    ],
  };
}
