import { z } from 'zod';
import type { SitesConfig } from '../../config/types.js';
import { addSite } from '../../config/sites.js';

export const name = 'add_site';

export const description =
  'Add a new WordPress site to the audit configuration. Requires site URL, username, and application password.';

export const inputSchema = z.object({
  id: z.string().describe('Unique site identifier (e.g., "production", "staging")'),
  label: z.string().describe('Human-readable label for the site'),
  url: z.string().url().describe('WordPress site URL (e.g., https://example.com)'),
  username: z.string().describe('WordPress admin username'),
  application_password: z
    .string()
    .describe('WordPress application password for authentication'),
  api_key: z.string().optional().describe('Optional WP Audit plugin API key'),
  features: z
    .array(z.string())
    .optional()
    .describe('Optional list of enabled features (e.g., ["woocommerce"])'),
});

export type Input = z.infer<typeof inputSchema>;

export async function handler(input: Input, _config: SitesConfig, configPath: string) {
  const newConfig = await addSite(configPath, {
    id: input.id,
    label: input.label,
    url: input.url,
    username: input.username,
    application_password: input.application_password,
    api_key: input.api_key,
    features: input.features,
  });

  return {
    content: [
      {
        type: 'text' as const,
        text: JSON.stringify(
          {
            success: true,
            message: `Site "${input.id}" added successfully`,
            total_sites: newConfig.sites.length,
          },
          null,
          2,
        ),
      },
    ],
  };
}
