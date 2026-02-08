import { z } from 'zod';
import { writeFile } from 'node:fs/promises';
import { resolve } from 'node:path';
import { homedir } from 'node:os';
import type { SitesConfig, DiagnosticResult } from '../../config/types.js';
import { getSite } from '../../config/sites.js';
import { WpAuditClient } from '../../client/wp-audit-client.js';

export const name = 'export_report';

export const description =
  'Export a WordPress audit report to a file in JSON or markdown format.';

export const inputSchema = z.object({
  site_id: z.string().describe('The site identifier from your sites config'),
  format: z.enum(['json', 'markdown']).describe('Export format: json or markdown'),
  path: z
    .string()
    .optional()
    .describe(
      'File path to export to. Defaults to ~/wp-audit-report-{site_id}.{ext}',
    ),
});

export type Input = z.infer<typeof inputSchema>;

/** Group flat results by category */
function groupByCategory(results: DiagnosticResult[]) {
  const map = new Map<string, DiagnosticResult[]>();
  for (const r of results) {
    if (!map.has(r.category)) map.set(r.category, []);
    map.get(r.category)!.push(r);
  }
  return Array.from(map.entries()).map(([category, checks]) => ({
    category,
    label: category,
    checks,
  }));
}

export async function handler(input: Input, config: SitesConfig) {
  const site = getSite(config, input.site_id);
  const client = new WpAuditClient(site);

  const [diagnostics, summaryData, siteInfo, environment] = await Promise.all([
    client.getDiagnostics(),
    client.getSummary(),
    client.getSiteInfo(),
    client.getEnvironment(),
  ]);

  const ext = input.format === 'json' ? 'json' : 'md';
  const defaultPath = resolve(
    homedir(),
    `wp-audit-report-${input.site_id}.${ext}`,
  );
  const outputPath = input.path
    ? resolve(input.path.replace(/^~/, homedir()))
    : defaultPath;

  let content: string;

  if (input.format === 'json') {
    content = JSON.stringify(
      {
        report: {
          site_id: input.site_id,
          site_url: site.url,
          generated_at: new Date().toISOString(),
          summary: summaryData.summary,
          site_info: siteInfo,
          environment,
          diagnostics: diagnostics.results,
        },
      },
      null,
      2,
    );
  } else {
    const { summary } = summaryData;
    const info = siteInfo as unknown as Record<string, unknown>;
    const wp = (info.wordpress ?? {}) as Record<string, string>;
    const env = environment as unknown as Record<string, unknown>;
    const php = (env.php ?? {}) as Record<string, string>;

    const lines: string[] = [];
    lines.push(`# WordPress Audit Report`);
    lines.push(`**Site:** ${input.site_id} (${site.url})`);
    lines.push(`**Generated:** ${new Date().toISOString()}`);
    lines.push(`**WordPress:** ${wp.version ?? 'unknown'}`);
    lines.push(`**PHP:** ${php.version ?? 'unknown'}`);
    lines.push('');
    lines.push('## Summary');
    lines.push(`| Status | Count |`);
    lines.push(`|--------|-------|`);
    lines.push(`| Critical | ${summary.critical} |`);
    lines.push(`| Warning | ${summary.warning} |`);
    lines.push(`| Good | ${summary.good} |`);
    lines.push(`| Info | ${summary.info} |`);
    lines.push('');

    const categories = groupByCategory(diagnostics.results);
    for (const cat of categories) {
      lines.push(`## ${cat.label}`);
      lines.push('');
      for (const check of cat.checks) {
        const badge =
          check.status === 'critical'
            ? '**CRITICAL**'
            : check.status === 'warning'
              ? '**WARNING**'
              : check.status === 'good'
                ? 'GOOD'
                : 'INFO';
        lines.push(`- ${badge}: ${check.label} - ${check.description}`);
      }
      lines.push('');
    }

    content = lines.join('\n');
  }

  await writeFile(outputPath, content, 'utf-8');

  return {
    content: [
      {
        type: 'text' as const,
        text: JSON.stringify(
          {
            success: true,
            format: input.format,
            path: outputPath,
            size_bytes: Buffer.byteLength(content),
          },
          null,
          2,
        ),
      },
    ],
  };
}
