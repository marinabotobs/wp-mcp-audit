import { z } from 'zod';
import type { SitesConfig, DiagnosticResult } from '../../config/types.js';
import { getSite } from '../../config/sites.js';
import { WpAuditClient } from '../../client/wp-audit-client.js';

export const name = 'compare_diagnostics';

export const description =
  'Compare diagnostic results between two WordPress sites side by side. Optionally filter by category.';

export const inputSchema = z.object({
  site_id_a: z.string().describe('First site identifier'),
  site_id_b: z.string().describe('Second site identifier'),
  category: z
    .string()
    .optional()
    .describe('Optional category to compare (e.g., security, performance)'),
});

export type Input = z.infer<typeof inputSchema>;

export async function handler(input: Input, config: SitesConfig) {
  const siteA = getSite(config, input.site_id_a);
  const siteB = getSite(config, input.site_id_b);
  const clientA = new WpAuditClient(siteA);
  const clientB = new WpAuditClient(siteB);

  let checksA: DiagnosticResult[];
  let checksB: DiagnosticResult[];

  if (input.category) {
    const catA = await clientA.getDiagnosticsCategory(input.category);
    const catB = await clientB.getDiagnosticsCategory(input.category);
    checksA = catA.results;
    checksB = catB.results;
  } else {
    const [diagA, diagB] = await Promise.all([
      clientA.getDiagnostics(),
      clientB.getDiagnostics(),
    ]);
    checksA = diagA.results;
    checksB = diagB.results;
  }

  // Group checks by category
  const allCategories = new Set([
    ...checksA.map((c) => c.category),
    ...checksB.map((c) => c.category),
  ]);

  const comparison: Record<string, unknown>[] = [];

  for (const cat of allCategories) {
    const catChecksA = checksA.filter((c) => c.category === cat);
    const catChecksB = checksB.filter((c) => c.category === cat);

    const allCheckIds = new Set([
      ...catChecksA.map((c) => c.id),
      ...catChecksB.map((c) => c.id),
    ]);

    const checkComparisons = [];
    for (const checkId of allCheckIds) {
      const a = catChecksA.find((c) => c.id === checkId);
      const b = catChecksB.find((c) => c.id === checkId);
      checkComparisons.push({
        check_id: checkId,
        label: a?.label ?? b?.label,
        site_a_status: a?.status ?? 'not_available',
        site_b_status: b?.status ?? 'not_available',
        differs: a?.status !== b?.status,
      });
    }

    comparison.push({
      category: cat,
      checks: checkComparisons,
      differences: checkComparisons.filter((c) => c.differs).length,
    });
  }

  return {
    content: [
      {
        type: 'text' as const,
        text: JSON.stringify(
          {
            site_a: input.site_id_a,
            site_b: input.site_id_b,
            category_filter: input.category ?? 'all',
            comparison,
          },
          null,
          2,
        ),
      },
    ],
  };
}
