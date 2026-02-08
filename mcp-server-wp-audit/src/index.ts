import { Server } from '@modelcontextprotocol/sdk/server/index.js';
import { StdioServerTransport } from '@modelcontextprotocol/sdk/server/stdio.js';
import {
  CallToolRequestSchema,
  ListToolsRequestSchema,
  ListResourcesRequestSchema,
  ReadResourceRequestSchema,
  ListPromptsRequestSchema,
  GetPromptRequestSchema,
} from '@modelcontextprotocol/sdk/types.js';
import { z } from 'zod';
import { readFile } from 'node:fs/promises';
import { fileURLToPath } from 'node:url';
import { dirname, resolve } from 'node:path';

import type { SitesConfig } from './config/types.js';
import { WpAuditError } from './config/types.js';
import { loadSitesConfig } from './config/sites.js';

import * as runDiagnostics from './tools/diagnostics/run-diagnostics.js';
import * as runCategory from './tools/diagnostics/run-category.js';
import * as summary from './tools/diagnostics/summary.js';
import * as compare from './tools/diagnostics/compare.js';
import * as checkConflicts from './tools/diagnostics/check-conflicts.js';
import * as listFixes from './tools/fixes/list-fixes.js';
import * as previewFix from './tools/fixes/preview-fix.js';
import * as applyFix from './tools/fixes/apply-fix.js';
import * as rollbackFix from './tools/fixes/rollback-fix.js';
import * as siteInfo from './tools/site-info/site-info.js';
import * as environment from './tools/site-info/environment.js';
import * as recommendedSettings from './tools/site-info/recommended-settings.js';
import * as listSites from './tools/multi-site/list-sites.js';
import * as addSite from './tools/multi-site/add-site.js';
import * as batchDiagnostics from './tools/multi-site/batch-diagnostics.js';
import * as wcHealth from './tools/woocommerce/wc-health.js';
import * as wcOrderIssues from './tools/woocommerce/wc-order-issues.js';
import * as generateReport from './tools/reporting/generate-report.js';
import * as exportReport from './tools/reporting/export-report.js';
import * as listPluginFiles from './tools/files/list-plugin-files.js';
import * as listThemeFiles from './tools/files/list-theme-files.js';
import * as readFileTool from './tools/files/read-file.js';
import * as writeFileTool from './tools/files/write-file.js';
import * as patchFileTool from './tools/files/patch-file.js';
import * as rollbackFileTool from './tools/files/rollback-file.js';
import * as dbQuery from './tools/database/query.js';
import * as dbExecute from './tools/database/execute.js';
import * as dbTables from './tools/database/tables.js';
import * as dbTableSample from './tools/database/table-sample.js';
import * as dbOptions from './tools/database/options.js';
import { auditWorkflowPrompt } from './prompts/audit-workflow.js';

const __filename = fileURLToPath(import.meta.url);
const __dirname = dirname(__filename);

interface ToolModule {
  name: string;
  description: string;
  inputSchema: z.ZodType;
  // eslint-disable-next-line @typescript-eslint/no-explicit-any
  handler: (input: any, config: SitesConfig, configPath: string) => Promise<{
    content: Array<{ type: string; text: string }>;
  }>;
}

const tools: ToolModule[] = [
  runDiagnostics,
  runCategory,
  summary,
  compare,
  checkConflicts,
  listFixes,
  previewFix,
  applyFix,
  rollbackFix,
  siteInfo,
  environment,
  recommendedSettings,
  listSites,
  addSite,
  batchDiagnostics,
  wcHealth,
  wcOrderIssues,
  generateReport,
  exportReport,
  listPluginFiles,
  listThemeFiles,
  readFileTool,
  writeFileTool,
  patchFileTool,
  rollbackFileTool,
  dbQuery,
  dbExecute,
  dbTables,
  dbTableSample,
  dbOptions,
];

function zodToJsonSchema(schema: z.ZodType): Record<string, unknown> {
  if (schema instanceof z.ZodObject) {
    const shape = schema.shape;
    const properties: Record<string, unknown> = {};
    const required: string[] = [];

    for (const [key, value] of Object.entries(shape)) {
      const zodVal = value as z.ZodType;
      properties[key] = zodFieldToJson(zodVal);
      if (!isOptional(zodVal)) {
        required.push(key);
      }
    }

    const result: Record<string, unknown> = {
      type: 'object',
      properties,
    };
    if (required.length > 0) {
      result.required = required;
    }
    return result;
  }
  return { type: 'object', properties: {} };
}

function isOptional(schema: z.ZodType): boolean {
  if (schema instanceof z.ZodOptional) return true;
  if (schema instanceof z.ZodDefault) return true;
  return false;
}

function zodFieldToJson(schema: z.ZodType): Record<string, unknown> {
  if (schema instanceof z.ZodOptional) {
    return zodFieldToJson(schema.unwrap());
  }
  if (schema instanceof z.ZodDefault) {
    const inner = zodFieldToJson(schema.removeDefault());
    inner.default = schema._def.defaultValue();
    return inner;
  }
  if (schema instanceof z.ZodString) {
    const result: Record<string, unknown> = { type: 'string' };
    if (schema.description) result.description = schema.description;
    return result;
  }
  if (schema instanceof z.ZodNumber) {
    const result: Record<string, unknown> = { type: 'number' };
    if (schema.description) result.description = schema.description;
    return result;
  }
  if (schema instanceof z.ZodBoolean) {
    const result: Record<string, unknown> = { type: 'boolean' };
    if (schema.description) result.description = schema.description;
    return result;
  }
  if (schema instanceof z.ZodEnum) {
    return { type: 'string', enum: schema.options };
  }
  if (schema instanceof z.ZodArray) {
    return {
      type: 'array',
      items: zodFieldToJson(schema.element),
    };
  }
  return { type: 'string' };
}

export async function createServer(configPath: string) {
  let config = await loadSitesConfig(configPath);

  const server = new Server(
    {
      name: 'wp-audit',
      version: '1.0.0',
    },
    {
      capabilities: {
        tools: {},
        resources: {},
        prompts: {},
      },
    },
  );

  // List tools
  server.setRequestHandler(ListToolsRequestSchema, async () => {
    return {
      tools: tools.map((tool) => ({
        name: tool.name,
        description: tool.description,
        inputSchema: zodToJsonSchema(tool.inputSchema),
      })),
    };
  });

  // Call tool
  server.setRequestHandler(CallToolRequestSchema, async (request) => {
    const { name, arguments: args } = request.params;

    const tool = tools.find((t) => t.name === name);
    if (!tool) {
      return {
        content: [
          {
            type: 'text',
            text: `Unknown tool: ${name}. Available tools: ${tools.map((t) => t.name).join(', ')}`,
          },
        ],
        isError: true,
      };
    }

    try {
      // Reload config on each call to pick up changes
      config = await loadSitesConfig(configPath);

      const validatedInput = tool.inputSchema.parse(args ?? {});
      return await tool.handler(validatedInput, config, configPath);
    } catch (error) {
      if (error instanceof z.ZodError) {
        return {
          content: [
            {
              type: 'text',
              text: `Invalid input: ${error.errors.map((e) => `${e.path.join('.')}: ${e.message}`).join(', ')}`,
            },
          ],
          isError: true,
        };
      }
      if (error instanceof WpAuditError) {
        return {
          content: [
            {
              type: 'text',
              text: JSON.stringify(
                {
                  error: error.message,
                  status_code: error.statusCode,
                  endpoint: error.endpoint,
                  details: error.details,
                },
                null,
                2,
              ),
            },
          ],
          isError: true,
        };
      }
      return {
        content: [
          {
            type: 'text',
            text: `Error: ${(error as Error).message}`,
          },
        ],
        isError: true,
      };
    }
  });

  // List resources
  server.setRequestHandler(ListResourcesRequestSchema, async () => {
    return {
      resources: [
        {
          uri: 'wp-audit://resources/known-conflicts',
          name: 'Known Plugin Conflicts',
          description:
            'Database of known WordPress plugin conflicts and their resolutions',
          mimeType: 'application/json',
        },
        {
          uri: 'wp-audit://resources/recommended-settings',
          name: 'Recommended Settings',
          description:
            'Recommended WordPress, PHP, database, security, and performance settings',
          mimeType: 'application/json',
        },
      ],
    };
  });

  // Read resource
  server.setRequestHandler(ReadResourceRequestSchema, async (request) => {
    const { uri } = request.params;
    const resourcesDir = resolve(__dirname, 'resources');

    if (uri === 'wp-audit://resources/known-conflicts') {
      const data = await readFile(
        resolve(resourcesDir, 'known-conflicts.json'),
        'utf-8',
      );
      return {
        contents: [
          {
            uri,
            mimeType: 'application/json',
            text: data,
          },
        ],
      };
    }

    if (uri === 'wp-audit://resources/recommended-settings') {
      const data = await readFile(
        resolve(resourcesDir, 'recommended-settings.json'),
        'utf-8',
      );
      return {
        contents: [
          {
            uri,
            mimeType: 'application/json',
            text: data,
          },
        ],
      };
    }

    throw new Error(`Unknown resource: ${uri}`);
  });

  // List prompts
  server.setRequestHandler(ListPromptsRequestSchema, async () => {
    return {
      prompts: [
        {
          name: auditWorkflowPrompt.name,
          description: auditWorkflowPrompt.description,
          arguments: auditWorkflowPrompt.arguments,
        },
      ],
    };
  });

  // Get prompt
  server.setRequestHandler(GetPromptRequestSchema, async (request) => {
    const { name, arguments: args } = request.params;

    if (name === auditWorkflowPrompt.name) {
      if (!args?.site_id) {
        throw new Error('site_id argument is required for audit_workflow prompt');
      }
      return {
        description: auditWorkflowPrompt.description,
        messages: auditWorkflowPrompt.getMessages({
          site_id: args.site_id as string,
          focus: args.focus as string | undefined,
        }),
      };
    }

    throw new Error(`Unknown prompt: ${name}`);
  });

  return server;
}

export async function startServer(configPath: string) {
  const server = await createServer(configPath);
  const transport = new StdioServerTransport();
  await server.connect(transport);
  return server;
}
