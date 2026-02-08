import { z } from 'zod';
import type { SitesConfig } from '../../config/types.js';
import { getSite } from '../../config/sites.js';
import { WpAuditClient } from '../../client/wp-audit-client.js';

export const name = 'db_options';

export const description =
  'Read or search WordPress options (wp_options table). Provide specific option names to read their values, or a search pattern to find options matching a name pattern. Use this to inspect plugin settings, site configuration, and debug option-related issues.';

export const inputSchema = z.object({
  site_id: z.string().describe('The site identifier from your sites config'),
  names: z
    .array(z.string())
    .optional()
    .describe(
      'Specific option names to read (e.g., ["siteurl", "blogname", "active_plugins"])',
    ),
  search: z
    .string()
    .optional()
    .describe(
      'Search pattern to find options by name (e.g., "woocommerce" finds all options containing "woocommerce")',
    ),
  limit: z
    .number()
    .optional()
    .default(50)
    .describe('Maximum results for search (default 50, max 500)'),
});

export type Input = z.infer<typeof inputSchema>;

export async function handler(input: Input, config: SitesConfig) {
  const site = getSite(config, input.site_id);
  const client = new WpAuditClient(site);

  if (input.names && input.names.length > 0) {
    const result = await client.getOptions(input.names);
    return {
      content: [
        {
          type: 'text' as const,
          text: JSON.stringify(
            { site_id: input.site_id, options: result },
            null,
            2,
          ),
        },
      ],
    };
  }

  if (input.search) {
    const result = await client.searchOptions(input.search, input.limit);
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

  return {
    content: [
      {
        type: 'text' as const,
        text: 'Please provide either "names" (array of option names) or "search" (pattern to search for).',
      },
    ],
    isError: true,
  };
}
