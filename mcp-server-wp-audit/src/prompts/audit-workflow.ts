export const auditWorkflowPrompt = {
  name: 'audit_workflow',
  description:
    'A guided workflow for performing a comprehensive WordPress site audit. Walks through diagnostics, analysis, and remediation steps.',
  arguments: [
    {
      name: 'site_id',
      description: 'The site identifier to audit',
      required: true,
    },
    {
      name: 'focus',
      description:
        'Optional focus area: security, performance, updates, all (default: all)',
      required: false,
    },
  ],
  getMessages(args: { site_id: string; focus?: string }) {
    const focus = args.focus ?? 'all';

    return [
      {
        role: 'user' as const,
        content: {
          type: 'text' as const,
          text: `Please perform a comprehensive WordPress audit for site "${args.site_id}" with focus on: ${focus}.

Follow this workflow:

## Step 1: Site Overview
Use the \`site_info\` and \`environment_info\` tools to get the site's WordPress version, PHP version, active plugins, theme, and server environment.

## Step 2: Run Diagnostics
${
  focus === 'all'
    ? `Use \`run_diagnostics\` to run all checks across every category.`
    : `Use \`run_category_diagnostics\` with category "${focus}" to run targeted checks.`
}

## Step 3: Review Summary
Use \`diagnostics_summary\` to get an overview of how many critical, warning, good, and info results there are.

## Step 4: Analyze Critical Issues
For any critical or warning issues found:
- Explain what the issue is and why it matters
- Assess the risk level and potential impact
- Recommend whether an automated fix or manual intervention is best

## Step 5: Review Available Fixes
Use \`list_fixes\` to see what automated fixes are available.
For each relevant fix, use \`preview_fix\` to show what would change.

## Step 6: Recommendations
Provide a prioritized list of actions:
1. Critical issues that need immediate attention
2. Warning issues that should be addressed soon
3. Best practice improvements for long-term health

## Step 7: Report
Use \`generate_report\` to create a formatted summary of findings.

Please proceed with Step 1 now.`,
        },
      },
    ];
  },
};
