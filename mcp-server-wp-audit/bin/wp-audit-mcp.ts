#!/usr/bin/env node

import { startServer } from '../src/index.js';

const DEFAULT_CONFIG_PATH = '~/.wp-audit/sites.json';

async function main() {
  const configPath = process.env.WP_AUDIT_SITES_CONFIG ?? DEFAULT_CONFIG_PATH;

  try {
    await startServer(configPath);
  } catch (error) {
    console.error('Failed to start WP Audit MCP server:', (error as Error).message);
    process.exit(1);
  }
}

main();
