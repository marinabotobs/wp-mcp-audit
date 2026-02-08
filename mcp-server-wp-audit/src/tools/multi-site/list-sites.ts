import { z } from 'zod';
import type { SitesConfig } from '../../config/types.js';

export const name = 'list_sites';

export const description =
  'List all configured WordPress sites available for auditing.';

export const inputSchema = z.object({});

export type Input = z.infer<typeof inputSchema>;

export async function handler(_input: Input, config: SitesConfig) {
  const sites = config.sites.map((s) => ({
    id: s.id,
    label: s.label,
    url: s.url,
    features: s.features ?? [],
    has_api_key: !!s.api_key,
  }));

  return {
    content: [
      {
        type: 'text' as const,
        text: JSON.stringify(
          {
            total: sites.length,
            sites,
          },
          null,
          2,
        ),
      },
    ],
  };
}
