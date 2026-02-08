import type {
  SiteConfig,
  DiagnosticResult,
  DiagnosticSummary,
  FixInfo,
  FixPreview,
  FixResult,
  RollbackResult,
  SiteInfo,
  EnvironmentInfo,
  WcHealthResult,
  WcOrderIssue,
  PluginEntry,
  ThemeEntry,
  FileListResult,
  FileReadResult,
  FileWriteResult,
  FilePatchResult,
  FileRollbackResult,
  QueryResult,
  ExecuteResult,
  TableListResult,
  TableSchemaResult,
  TableSampleResult,
  OptionSearchResult,
} from '../config/types.js';
import { WpAuditError } from '../config/types.js';
import { buildAuthHeaders } from './auth.js';

const DEFAULT_TIMEOUT = 30_000;
const API_NAMESPACE = 'wp-mcp-audit/v1';

export class WpAuditClient {
  private baseUrl: string;
  private headers: Record<string, string>;
  private timeout: number;

  constructor(site: SiteConfig, timeout = DEFAULT_TIMEOUT) {
    this.baseUrl = site.url.replace(/\/+$/, '');
    this.headers = buildAuthHeaders(site);
    this.timeout = timeout;
  }

  private async request<T>(
    method: string,
    endpoint: string,
    body?: Record<string, unknown>,
  ): Promise<T> {
    const url = `${this.baseUrl}/wp-json/${API_NAMESPACE}/${endpoint}`;
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), this.timeout);

    try {
      const response = await fetch(url, {
        method,
        headers: this.headers,
        body: body ? JSON.stringify(body) : undefined,
        signal: controller.signal,
      });

      if (!response.ok) {
        let details: Record<string, unknown> | undefined;
        try {
          details = (await response.json()) as Record<string, unknown>;
        } catch {
          // response body may not be JSON
        }
        throw new WpAuditError(
          `HTTP ${response.status}: ${response.statusText}`,
          response.status,
          endpoint,
          details,
        );
      }

      const json = (await response.json()) as Record<string, unknown>;

      // Unwrap the {success, data} envelope used by the plugin's REST API.
      if (json && typeof json === 'object' && 'success' in json && 'data' in json) {
        return json.data as T;
      }

      return json as T;
    } catch (error) {
      if (error instanceof WpAuditError) throw error;
      if (error instanceof DOMException && error.name === 'AbortError') {
        throw new WpAuditError(
          `Request timed out after ${this.timeout}ms`,
          408,
          endpoint,
        );
      }
      throw new WpAuditError(
        `Network error: ${(error as Error).message}`,
        0,
        endpoint,
      );
    } finally {
      clearTimeout(timer);
    }
  }

  async getDiagnostics(): Promise<{ total: number; results: DiagnosticResult[] }> {
    return this.request<{ total: number; results: DiagnosticResult[] }>('GET', 'diagnostics');
  }

  async getDiagnosticsCategory(
    category: string,
  ): Promise<{ category: string; total: number; results: DiagnosticResult[] }> {
    return this.request<{ category: string; total: number; results: DiagnosticResult[] }>(
      'GET',
      `diagnostics/${encodeURIComponent(category)}`,
    );
  }

  async getDiagnosticCheck(
    category: string,
    checkId: string,
  ): Promise<DiagnosticResult> {
    return this.request<DiagnosticResult>(
      'GET',
      `diagnostics/${encodeURIComponent(category)}/${encodeURIComponent(checkId)}`,
    );
  }

  async getSummary(): Promise<{ summary: DiagnosticSummary; categories: string[] }> {
    return this.request<{ summary: DiagnosticSummary; categories: string[] }>('GET', 'diagnostics/summary');
  }

  async getFixes(): Promise<FixInfo[]> {
    return this.request<FixInfo[]>('GET', 'fixes');
  }

  async previewFix(fixId: string): Promise<FixPreview> {
    return this.request<FixPreview>(
      'POST',
      `fixes/${encodeURIComponent(fixId)}/preview`,
    );
  }

  async applyFix(
    fixId: string,
    params?: Record<string, unknown>,
  ): Promise<FixResult> {
    return this.request<FixResult>(
      'POST',
      `fixes/${encodeURIComponent(fixId)}/apply`,
      params,
    );
  }

  async rollbackFix(fixId: string, backupId: string): Promise<RollbackResult> {
    return this.request<RollbackResult>(
      'POST',
      `fixes/${encodeURIComponent(fixId)}/rollback`,
      { backup_id: backupId },
    );
  }

  async getSiteInfo(): Promise<SiteInfo> {
    return this.request<SiteInfo>('GET', 'site-info');
  }

  async getEnvironment(): Promise<EnvironmentInfo> {
    return this.request<EnvironmentInfo>('GET', 'site-info/environment');
  }

  async getWcHealth(): Promise<WcHealthResult> {
    return this.request<WcHealthResult>('GET', 'woocommerce/health');
  }

  async getWcOrderIssues(): Promise<WcOrderIssue[]> {
    return this.request<WcOrderIssue[]>('GET', 'woocommerce/order-issues');
  }

  // File access methods

  async listPlugins(): Promise<PluginEntry[]> {
    return this.request<PluginEntry[]>('GET', 'files/plugins');
  }

  async listThemes(): Promise<ThemeEntry[]> {
    return this.request<ThemeEntry[]>('GET', 'files/themes');
  }

  async listPluginFiles(slug: string): Promise<FileListResult> {
    return this.request<FileListResult>(
      'GET',
      `files/plugins/${encodeURIComponent(slug)}`,
    );
  }

  async listThemeFiles(slug: string): Promise<FileListResult> {
    return this.request<FileListResult>(
      'GET',
      `files/themes/${encodeURIComponent(slug)}`,
    );
  }

  async readFile(
    type: 'plugin' | 'theme',
    slug: string,
    file: string,
  ): Promise<FileReadResult> {
    return this.request<FileReadResult>('POST', 'files/read', {
      type,
      slug,
      file,
    });
  }

  async writeFile(
    type: 'plugin' | 'theme',
    slug: string,
    file: string,
    content: string,
  ): Promise<FileWriteResult> {
    return this.request<FileWriteResult>('POST', 'files/write', {
      type,
      slug,
      file,
      content,
    });
  }

  async patchFile(
    type: 'plugin' | 'theme',
    slug: string,
    file: string,
    search: string,
    replace: string,
  ): Promise<FilePatchResult> {
    return this.request<FilePatchResult>('POST', 'files/patch', {
      type,
      slug,
      file,
      search,
      replace,
    });
  }

  async rollbackFile(backupId: string): Promise<FileRollbackResult> {
    return this.request<FileRollbackResult>('POST', 'files/rollback', {
      backup_id: backupId,
    });
  }

  // Database methods

  async runQuery(sql: string): Promise<QueryResult> {
    return this.request<QueryResult>('POST', 'database/query', { sql });
  }

  async executeQuery(
    sql: string,
    confirm = false,
  ): Promise<ExecuteResult> {
    return this.request<ExecuteResult>('POST', 'database/execute', {
      sql,
      confirm,
    });
  }

  async listTables(): Promise<TableListResult> {
    return this.request<TableListResult>('GET', 'database/tables');
  }

  async getTableSchema(table: string): Promise<TableSchemaResult> {
    return this.request<TableSchemaResult>(
      'GET',
      `database/tables/${encodeURIComponent(table)}/schema`,
    );
  }

  async getTableSample(
    table: string,
    limit = 20,
  ): Promise<TableSampleResult> {
    return this.request<TableSampleResult>(
      'GET',
      `database/tables/${encodeURIComponent(table)}/sample?limit=${limit}`,
    );
  }

  async getOptions(
    names: string[],
  ): Promise<Record<string, { exists: boolean; value: unknown; type: string | null }>> {
    return this.request('POST', 'database/options/get', { names });
  }

  async searchOptions(
    pattern: string,
    limit = 50,
  ): Promise<OptionSearchResult> {
    return this.request<OptionSearchResult>('POST', 'database/options/search', {
      pattern,
      limit,
    });
  }
}
