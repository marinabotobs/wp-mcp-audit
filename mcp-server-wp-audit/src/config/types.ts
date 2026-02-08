export interface SiteConfig {
  id: string;
  label: string;
  url: string;
  username: string;
  application_password: string;
  api_key?: string;
  features?: string[];
}

export interface SitesConfig {
  sites: SiteConfig[];
}

export interface DiagnosticResult {
  id: string;
  category: string;
  label: string;
  status: 'good' | 'warning' | 'critical' | 'info';
  severity: number;
  description: string;
  details: Record<string, unknown>;
  fix?: {
    id: string;
    type: string;
  };
  timestamp: string;
}

export interface DiagnosticCategory {
  category: string;
  label: string;
  checks: DiagnosticResult[];
}

export interface DiagnosticSummary {
  good: number;
  warning: number;
  critical: number;
  info: number;
  total: number;
  categories: Record<string, { good: number; warning: number; critical: number; info: number }>;
}

export interface FixInfo {
  id: string;
  label: string;
  description: string;
  type: string;
  risk_level: 'low' | 'medium' | 'high';
  requires_confirmation: boolean;
  related_check: string;
}

export interface FixPreview {
  id: string;
  label: string;
  changes: Record<string, unknown>;
  risk_level: string;
  reversible: boolean;
  estimated_impact: string;
}

export interface FixResult {
  id: string;
  success: boolean;
  message: string;
  backup_id?: string;
  changes?: Record<string, unknown>;
}

export interface RollbackResult {
  id: string;
  success: boolean;
  message: string;
  restored_from: string;
}

export interface SiteInfo {
  wordpress_version: string;
  site_url: string;
  home_url: string;
  multisite: boolean;
  active_plugins: Array<{ name: string; version: string; slug: string }>;
  active_theme: { name: string; version: string; slug: string };
  user_count: number;
  post_count: number;
  language: string;
  timezone: string;
  permalink_structure: string;
}

export interface EnvironmentInfo {
  php_version: string;
  mysql_version: string;
  web_server: string;
  os: string;
  memory_limit: string;
  max_execution_time: number;
  upload_max_filesize: string;
  post_max_size: string;
  wp_debug: boolean;
  wp_debug_log: boolean;
  wp_cron: boolean;
  ssl: boolean;
  curl_version: string;
}

export interface WcHealthResult {
  woocommerce_version: string;
  store_status: string;
  product_count: number;
  order_count: number;
  payment_gateways: Array<{ id: string; title: string; enabled: boolean }>;
  shipping_methods: Array<{ id: string; title: string; enabled: boolean }>;
  issues: Array<{ id: string; severity: string; message: string }>;
}

export interface WcOrderIssue {
  id: string;
  order_id: number;
  issue_type: string;
  severity: string;
  message: string;
  details: Record<string, unknown>;
}

export interface FileEntry {
  file: string;
  size: number;
  modified: string;
}

export interface FileListResult {
  slug: string;
  total: number;
  files: FileEntry[];
}

export interface FileReadResult {
  type: string;
  slug: string;
  file: string;
  size: number;
  modified: string;
  mime_type: string;
  content: string;
}

export interface FileWriteResult {
  type: string;
  slug: string;
  file: string;
  backup_id: string;
  bytes_written: number;
  original_size: number;
  new_size: number;
}

export interface FilePatchResult {
  type: string;
  slug: string;
  file: string;
  backup_id: string;
  replacements: number;
  original_size: number;
  new_size: number;
}

export interface FileRollbackResult {
  type: string;
  slug: string;
  file: string;
  restored: boolean;
  size: number;
}

export interface PluginEntry {
  slug: string;
  name: string;
  version: string;
  active: boolean;
  main_file: string;
}

export interface ThemeEntry {
  slug: string;
  name: string;
  version: string;
  active: boolean;
  parent: string | null;
}

export interface QueryResult {
  rows: Record<string, unknown>[];
  row_count: number;
  elapsed_sec: number;
  query: string;
}

export interface ExecuteResult {
  affected_rows: number;
  elapsed_sec: number;
  query: string;
}

export interface TableInfo {
  table_name: string;
  engine: string;
  row_count: number;
  data_mb: number;
  index_mb: number;
  total_mb: number;
  collation: string;
  is_wordpress: boolean;
}

export interface TableListResult {
  database: string;
  prefix: string;
  total_mb: number;
  table_count: number;
  tables: TableInfo[];
}

export interface TableSchemaResult {
  table: string;
  columns: Array<{
    name: string;
    type: string;
    nullable: string;
    key: string;
    default: string | null;
    extra: string;
  }>;
  indexes: Array<{
    name: string;
    column_name: string;
    non_unique: number;
    seq: number;
  }>;
}

export interface TableSampleResult {
  table: string;
  total: number;
  returned: number;
  rows: Record<string, unknown>[];
}

export interface OptionResult {
  exists: boolean;
  value: unknown;
  type: string | null;
}

export interface OptionSearchResult {
  pattern: string;
  count: number;
  options: Array<{
    option_name: string;
    option_value: string;
    autoload: string;
    value_length: number;
    truncated: boolean;
  }>;
}

export class WpAuditError extends Error {
  constructor(
    message: string,
    public statusCode: number,
    public endpoint: string,
    public details?: Record<string, unknown>,
  ) {
    super(message);
    this.name = 'WpAuditError';
  }
}
