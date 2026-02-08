import { z } from 'zod';
import type { SitesConfig } from '../../config/types.js';
import { getSite } from '../../config/sites.js';
import { WpAuditClient } from '../../client/wp-audit-client.js';

export const name = 'list_plugin_files';

export const description =
  'List all readable files in a WordPress plugin directory. Returns file paths, sizes, and modification dates. Use this to explore a plugin before reading specific files.';

export const inputSchema = z.object({
  site_id: z.string().describe('The site identifier from your sites config'),
  slug: z
    .string()
    .optional()
    .describe(
      'Plugin slug (directory name). If omitted, lists all installed plugins instead of files.',
    ),
});

export type Input = z.infer<typeof inputSchema>;

export async function handler(input: Input, config: SitesConfig) {
  const site = getSite(config, input.site_id);
  const client = new WpAuditClient(site);

  if (!input.slug) {
    const plugins = await client.listPlugins();
    return {
      content: [
        {
          type: 'text' as const,
          text: JSON.stringify(
            { site_id: input.site_id, plugins },
            null,
            2,
          ),
        },
      ],
    };
  }

  const result = await client.listPluginFiles(input.slug);

  return {
    content: [
      {
        type: 'text' as const,
        text: JSON.stringify(
          { site_id: input.site_id, ...result },
          null,
          2,
        ),
      },
    ],
  };
}
