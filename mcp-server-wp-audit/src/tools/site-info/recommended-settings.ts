import { z } from 'zod';
import { readFile } from 'node:fs/promises';
import { fileURLToPath } from 'node:url';
import { dirname, resolve } from 'node:path';
import type { SitesConfig } from '../../config/types.js';
import { getSite } from '../../config/sites.js';
import { WpAuditClient } from '../../client/wp-audit-client.js';

const __filename = fileURLToPath(import.meta.url);
const __dirname = dirname(__filename);

export const name = 'check_recommended_settings';

export const description =
  'Compare a site\'s current environment against recommended WordPress, PHP, and security settings.';

export const inputSchema = z.object({
  site_id: z.string().describe('The site identifier from your sites config'),
});

export type Input = z.infer<typeof inputSchema>;

export async function handler(input: Input, config: SitesConfig) {
  const site = getSite(config, input.site_id);
  const client = new WpAuditClient(site);
  const env = await client.getEnvironment();

  const settingsPath = resolve(__dirname, '..', '..', 'resources', 'recommended-settings.json');
  const raw = await readFile(settingsPath, 'utf-8');
  const recommended = JSON.parse(raw) as Record<string, unknown>;

  const checks: Array<{
    setting: string;
    current: unknown;
    recommended: unknown;
    status: 'good' | 'warning' | 'critical';
    message: string;
  }> = [];

  // PHP version check
  const phpRec = (recommended as Record<string, Record<string, unknown>>).php;
  const minPhp = phpRec.min_version as string;
  const recPhp = phpRec.recommended_version as string;
  if (env.php_version < minPhp) {
    checks.push({
      setting: 'php_version',
      current: env.php_version,
      recommended: `>= ${recPhp}`,
      status: 'critical',
      message: `PHP ${env.php_version} is below minimum ${minPhp}`,
    });
  } else if (env.php_version < recPhp) {
    checks.push({
      setting: 'php_version',
      current: env.php_version,
      recommended: recPhp,
      status: 'warning',
      message: `PHP ${env.php_version} is below recommended ${recPhp}`,
    });
  } else {
    checks.push({
      setting: 'php_version',
      current: env.php_version,
      recommended: recPhp,
      status: 'good',
      message: `PHP version ${env.php_version} meets recommendation`,
    });
  }

  // WP_DEBUG check
  const wpRec = (recommended as Record<string, Record<string, Record<string, unknown>>>).wordpress;
  if (env.wp_debug && wpRec.wp_debug.production === false) {
    checks.push({
      setting: 'wp_debug',
      current: true,
      recommended: false,
      status: 'warning',
      message: 'WP_DEBUG is enabled; should be disabled in production',
    });
  } else {
    checks.push({
      setting: 'wp_debug',
      current: env.wp_debug,
      recommended: false,
      status: 'good',
      message: 'WP_DEBUG is properly configured',
    });
  }

  // SSL check
  const secRec = (recommended as Record<string, Record<string, Record<string, unknown>>>).security;
  if (!env.ssl && secRec.ssl.required === true) {
    checks.push({
      setting: 'ssl',
      current: false,
      recommended: true,
      status: 'critical',
      message: 'Site is not using HTTPS',
    });
  } else {
    checks.push({
      setting: 'ssl',
      current: env.ssl,
      recommended: true,
      status: 'good',
      message: 'Site is using HTTPS',
    });
  }

  // Memory limit check
  const memRec = phpRec.memory_limit as Record<string, string>;
  const memCurrent = parseInt(env.memory_limit, 10);
  const memMin = parseInt(memRec.min, 10);
  if (memCurrent < memMin) {
    checks.push({
      setting: 'memory_limit',
      current: env.memory_limit,
      recommended: memRec.recommended,
      status: 'warning',
      message: `Memory limit ${env.memory_limit} is below minimum ${memRec.min}`,
    });
  } else {
    checks.push({
      setting: 'memory_limit',
      current: env.memory_limit,
      recommended: memRec.recommended,
      status: 'good',
      message: `Memory limit ${env.memory_limit} meets requirements`,
    });
  }

  const criticalCount = checks.filter((c) => c.status === 'critical').length;
  const warningCount = checks.filter((c) => c.status === 'warning').length;

  return {
    content: [
      {
        type: 'text' as const,
        text: JSON.stringify(
          {
            site_id: input.site_id,
            total_checks: checks.length,
            critical: criticalCount,
            warnings: warningCount,
            checks,
          },
          null,
          2,
        ),
      },
    ],
  };
}
