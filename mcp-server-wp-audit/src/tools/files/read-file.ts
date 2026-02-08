import { z } from 'zod';
import type { SitesConfig } from '../../config/types.js';
import { getSite } from '../../config/sites.js';
import { WpAuditClient } from '../../client/wp-audit-client.js';

export const name = 'read_file';

export const description =
  'Read the contents of a plugin or theme file. Use this to inspect source code, configuration files, templates, or any text file within a plugin/theme directory. Maximum file size: 1 MB.';

export const inputSchema = z.object({
  site_id: z.string().describe('The site identifier from your sites config'),
  type: z
    .enum(['plugin', 'theme'])
    .describe("Whether the file is in a plugin or theme directory"),
  slug: z.string().describe('Plugin or theme slug (directory name)'),
  file: z
    .string()
    .describe(
      'Relative file path within the plugin/theme directory (e.g., "includes/class-example.php")',
    ),
});

export type Input = z.infer<typeof inputSchema>;

export async function handler(input: Input, config: SitesConfig) {
  const site = getSite(config, input.site_id);
  const client = new WpAuditClient(site);

  const result = await client.readFile(input.type, input.slug, input.file);

  return {
    content: [
      {
        type: 'text' as const,
        text: JSON.stringify(
          {
            site_id: input.site_id,
            type: result.type,
            slug: result.slug,
            file: result.file,
            size: result.size,
            modified: result.modified,
            mime_type: result.mime_type,
          },
          null,
          2,
        ),
      },
      {
        type: 'text' as const,
        text: result.content,
      },
    ],
  };
}
