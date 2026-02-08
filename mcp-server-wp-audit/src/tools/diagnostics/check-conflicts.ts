import { z } from 'zod';
import { readFile } from 'node:fs/promises';
import { fileURLToPath } from 'node:url';
import { dirname, resolve } from 'node:path';
import type { SitesConfig } from '../../config/types.js';
import { getSite } from '../../config/sites.js';
import { WpAuditClient } from '../../client/wp-audit-client.js';

const __filename = fileURLToPath(import.meta.url);
const __dirname = dirname(__filename);

interface Conflict {
  id: string;
  plugins: string[];
  description: string;
  severity: string;
  resolution: string;
}

export const name = 'check_plugin_conflicts';

export const description =
  'Check active plugins against a known database of plugin conflicts and incompatibilities.';

export const inputSchema = z.object({
  site_id: z.string().describe('The site identifier from your sites config'),
});

export type Input = z.infer<typeof inputSchema>;

export async function handler(input: Input, config: SitesConfig) {
  const site = getSite(config, input.site_id);
  const client = new WpAuditClient(site);
  const siteInfo = await client.getSiteInfo();

  const conflictsPath = resolve(__dirname, '..', '..', 'resources', 'known-conflicts.json');
  const raw = await readFile(conflictsPath, 'utf-8');
  const { conflicts } = JSON.parse(raw) as { conflicts: Conflict[] };

  const info = siteInfo as unknown as Record<string, unknown>;
  const activePlugins = (info.active_plugins ?? []) as Array<{ slug: string }>;
  const activeSlugs = activePlugins.map((p) => p.slug);
  const found: Array<Conflict & { matched_plugins: string[] }> = [];

  for (const conflict of conflicts) {
    const matched = conflict.plugins.filter((p) => activeSlugs.includes(p));
    if (matched.length >= 2) {
      found.push({ ...conflict, matched_plugins: matched });
    }
  }

  return {
    content: [
      {
        type: 'text' as const,
        text: JSON.stringify(
          {
            site_id: input.site_id,
            active_plugins: activeSlugs.length,
            conflicts_found: found.length,
            conflicts: found,
          },
          null,
          2,
        ),
      },
    ],
  };
}
