import { readFile, writeFile, mkdir } from 'node:fs/promises';
import { existsSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { homedir } from 'node:os';
import type { SiteConfig, SitesConfig } from './types.js';

function resolvePath(configPath: string): string {
  if (configPath.startsWith('~')) {
    return resolve(homedir(), configPath.slice(2));
  }
  return resolve(configPath);
}

export async function loadSitesConfig(configPath: string): Promise<SitesConfig> {
  const resolved = resolvePath(configPath);

  if (!existsSync(resolved)) {
    return { sites: [] };
  }

  const raw = await readFile(resolved, 'utf-8');
  const data = JSON.parse(raw) as SitesConfig;

  if (!data.sites || !Array.isArray(data.sites)) {
    throw new Error(`Invalid sites config: expected { sites: [...] } in ${resolved}`);
  }

  for (const site of data.sites) {
    if (!site.id || !site.url || !site.username || !site.application_password) {
      throw new Error(
        `Invalid site config for "${site.id || 'unknown'}": id, url, username, and application_password are required`,
      );
    }
  }

  return data;
}

export function getSite(config: SitesConfig, siteId: string): SiteConfig {
  const site = config.sites.find((s) => s.id === siteId);
  if (!site) {
    const available = config.sites.map((s) => s.id).join(', ');
    throw new Error(
      `Site "${siteId}" not found. Available sites: ${available || 'none configured'}`,
    );
  }
  return site;
}

export async function addSite(
  configPath: string,
  site: SiteConfig,
): Promise<SitesConfig> {
  const resolved = resolvePath(configPath);
  const config = await loadSitesConfig(configPath);

  const existing = config.sites.findIndex((s) => s.id === site.id);
  if (existing !== -1) {
    throw new Error(`Site "${site.id}" already exists in config`);
  }

  config.sites.push(site);

  const dir = dirname(resolved);
  if (!existsSync(dir)) {
    await mkdir(dir, { recursive: true });
  }

  await writeFile(resolved, JSON.stringify(config, null, 2), 'utf-8');
  return config;
}
