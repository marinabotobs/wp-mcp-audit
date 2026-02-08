import type { SiteConfig } from '../config/types.js';

export function buildAuthHeaders(site: SiteConfig): Record<string, string> {
  const credentials = Buffer.from(
    `${site.username}:${site.application_password}`,
  ).toString('base64');

  const headers: Record<string, string> = {
    Authorization: `Basic ${credentials}`,
    'Content-Type': 'application/json',
    Accept: 'application/json',
  };

  if (site.api_key) {
    headers['X-WP-Audit-Key'] = site.api_key;
  }

  return headers;
}
