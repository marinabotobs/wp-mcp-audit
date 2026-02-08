import { z } from 'zod';
import type { SitesConfig, DiagnosticResult } from '../../config/types.js';
import { getSite } from '../../config/sites.js';
import { WpAuditClient } from '../../client/wp-audit-client.js';

export const name = 'generate_report';

export const description =
  'Generate a formatted audit report for a WordPress site. Returns a comprehensive report in text or markdown format.';

export const inputSchema = z.object({
  site_id: z.string().describe('The site identifier from your sites config'),
  format: z
    .enum(['text', 'markdown'])
    .optional()
    .default('markdown')
    .describe('Report format: text or markdown (default: markdown)'),
});

export type Input = z.infer<typeof inputSchema>;

/** Group flat results into { category: string; checks: DiagnosticResult[] }[] */
function groupByCategory(results: DiagnosticResult[]) {
  const map = new Map<string, DiagnosticResult[]>();
  for (const r of results) {
    const cat = r.category;
    if (!map.has(cat)) map.set(cat, []);
    map.get(cat)!.push(r);
  }
  return Array.from(map.entries()).map(([category, checks]) => ({
    category,
    label: category,
    checks,
  }));
}

function formatMarkdown(
  siteId: string,
  siteUrl: string,
  results: DiagnosticResult[],
): string {
  const categories = groupByCategory(results);
  const lines: string[] = [];
  lines.push(`# WordPress Audit Report`);
  lines.push(`**Site:** ${siteId} (${siteUrl})`);
  lines.push(`**Date:** ${new Date().toISOString()}`);
  lines.push('');

  let totalGood = 0;
  let totalWarning = 0;
  let totalCritical = 0;
  let totalInfo = 0;

  for (const check of results) {
    if (check.status === 'good') totalGood++;
    else if (check.status === 'warning') totalWarning++;
    else if (check.status === 'critical') totalCritical++;
    else if (check.status === 'info') totalInfo++;
  }

  lines.push('## Summary');
  lines.push(`- Critical: ${totalCritical}`);
  lines.push(`- Warning: ${totalWarning}`);
  lines.push(`- Good: ${totalGood}`);
  lines.push(`- Info: ${totalInfo}`);
  lines.push('');

  for (const cat of categories) {
    lines.push(`## ${cat.label}`);
    lines.push('');

    for (const check of cat.checks) {
      const icon =
        check.status === 'critical'
          ? '[CRITICAL]'
          : check.status === 'warning'
            ? '[WARNING]'
            : check.status === 'good'
              ? '[GOOD]'
              : '[INFO]';
      lines.push(`### ${icon} ${check.label}`);
      lines.push(check.description);
      if (check.fix) {
        lines.push(`- **Fix available:** ${check.fix.id} (${check.fix.type})`);
      }
      lines.push('');
    }
  }

  return lines.join('\n');
}

function formatText(
  siteId: string,
  siteUrl: string,
  results: DiagnosticResult[],
): string {
  const categories = groupByCategory(results);
  const lines: string[] = [];
  lines.push('='.repeat(60));
  lines.push(`WORDPRESS AUDIT REPORT`);
  lines.push(`Site: ${siteId} (${siteUrl})`);
  lines.push(`Date: ${new Date().toISOString()}`);
  lines.push('='.repeat(60));
  lines.push('');

  for (const cat of categories) {
    lines.push('-'.repeat(40));
    lines.push(cat.label.toUpperCase());
    lines.push('-'.repeat(40));

    for (const check of cat.checks) {
      const status = `[${check.status.toUpperCase()}]`.padEnd(12);
      lines.push(`${status} ${check.label}`);
      lines.push(`             ${check.description}`);
      if (check.fix) {
        lines.push(`             Fix: ${check.fix.id} (${check.fix.type})`);
      }
    }
    lines.push('');
  }

  return lines.join('\n');
}

export async function handler(input: Input, config: SitesConfig) {
  const site = getSite(config, input.site_id);
  const client = new WpAuditClient(site);
  const { results } = await client.getDiagnostics();

  const report =
    input.format === 'text'
      ? formatText(input.site_id, site.url, results)
      : formatMarkdown(input.site_id, site.url, results);

  return {
    content: [
      {
        type: 'text' as const,
        text: report,
      },
    ],
  };
}
