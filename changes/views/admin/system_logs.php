<?php
$title = 'System Error Logs & Crash Forensics | TechScout Admin';
require __DIR__ . '/../layouts/admin_header.php';

$exportBaseParams = array_filter([
    'type' => $activeType ?? '',
    'status' => ($activeStatus ?? 'all') !== 'all' ? $activeStatus : '',
    'q' => $activeSearch ?? ''
], fn($v) => $v !== '');
$exportQueryStr = !empty($exportBaseParams) ? '&' . http_build_query($exportBaseParams) : '';

$topErrorGroups = $topErrorGroups ?? [];
$tableSizeMb = $tableSizeMb ?? 0.0;
$page = (int)($page ?? 1);
$perPage = (int)($perPage ?? 50);
$totalPages = (int)($totalPages ?? 1);
$filteredTotal = (int)($filteredTotal ?? count($logs));

// Build compact shareable markdown text for instant 1-click clipboard copy
$shareLines = [
    "# TechScout Error Logs Summary (" . gmdate('Y-m-d H:i') . " UTC)",
    "Total: " . number_format((int)$stats['total']) . " | Unresolved: " . number_format((int)$stats['unresolved']) . " | Size: " . number_format($tableSizeMb, 2) . " MB",
    ""
];
foreach ($topErrorGroups as $idx => $g) {
    $shareLines[] = ($idx + 1) . ". [" . ($g['error_type'] ?? 'ERROR') . "] x" . (int)$g['occurrences']
        . " — " . preg_replace('/\s+/', ' ', (string)($g['msg_prefix'] ?? ''))
        . " (" . basename((string)($g['file'] ?: 'unknown')) . ":" . (int)($g['line'] ?? 0) . ")"
        . " | URI: " . ($g['sample_uri'] ?? '/');
}
$shareableSummaryText = implode("\n", $shareLines);
?>

<style>
  .syslogs-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.75rem;
    flex-wrap: wrap;
    gap: 1rem;
  }
  .syslogs-title {
    font-size: 1.65rem;
    color: var(--admin-text-main);
    margin: 0;
    font-family: 'Outfit', sans-serif;
    font-weight: 800;
  }
  .syslogs-muted {
    color: var(--admin-text-muted);
    font-size: 0.82rem;
  }
  .syslogs-panel {
    background: var(--admin-card-bg);
    border: 1px solid var(--admin-border-subtle);
    border-radius: 14px;
    padding: 1.25rem;
    margin-bottom: 1.5rem;
  }
  .syslogs-input {
    width: 100%;
    background: var(--admin-bg-surface);
    border: 1px solid var(--admin-border-subtle);
    padding: 0.52rem 0.85rem;
    border-radius: 8px;
    color: var(--admin-text-main);
    font-size: 0.85rem;
  }
  .syslogs-bulk-bar {
    display: none;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 0.75rem;
    padding: 0.85rem 1.25rem;
    margin-bottom: 1rem;
    border-radius: 12px;
    background: rgba(56, 189, 248, 0.12);
    border: 1px solid rgba(56, 189, 248, 0.35);
    color: var(--admin-text-main);
  }
  .syslogs-bulk-bar.is-visible {
    display: flex;
  }
  .syslogs-group-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 1rem;
    padding: 0.75rem 0.9rem;
    border-bottom: 1px solid var(--admin-border-subtle);
    flex-wrap: wrap;
  }
  .syslogs-group-row:last-child {
    border-bottom: none;
  }
  .syslogs-msg-text {
    font-weight: 700;
    color: var(--admin-text-main);
    font-size: 0.86rem;
    line-height: 1.4;
    max-width: 480px;
    word-break: break-word;
  }
  .syslogs-uri-text {
    color: var(--admin-text-main);
    margin-left: 0.3rem;
  }
  .syslogs-device-text {
    color: var(--admin-text-muted);
    font-size: 0.74rem;
    margin-top: 0.2rem;
  }
  .syslogs-checkbox {
    width: 16px;
    height: 16px;
    accent-color: #38bdf8;
    cursor: pointer;
  }
  .inspector-tab-btn {
    background: transparent;
    border: none;
    border-bottom: 2px solid transparent;
    color: var(--admin-text-muted);
    font-size: 0.85rem;
    font-weight: 700;
    padding: 0.85rem 1rem;
    cursor: pointer;
    transition: all 0.2s ease;
    white-space: nowrap;
  }
  .inspector-tab-btn:hover {
    color: var(--admin-text-main);
  }
  .inspector-tab-btn.active {
    color: #38bdf8;
    border-bottom-color: #38bdf8;
    background: rgba(56, 189, 248, 0.08);
  }
  .inspector-panel {
    animation: fadeIn 0.15s ease;
  }
  @keyframes fadeIn {
    from { opacity: 0; transform: translateY(4px); }
    to { opacity: 1; transform: translateY(0); }
  }
  .syslogs-pagination {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 0.75rem;
    padding: 1rem 1.25rem;
    border-top: 1px solid var(--admin-border-subtle);
  }
</style>

<div class="admin-content-inner">
  <!-- Page Header -->
  <div class="syslogs-header">
    <div>
      <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.25rem; flex-wrap: wrap;">
        <span class="ts-badge ts-badge-pink" style="font-size: 0.68rem; font-weight: 800;">CRASH TELEMETRY &amp; FORENSICS HUD</span>
        <span class="ts-badge ts-badge-cyan" style="font-size: 0.68rem; font-family: var(--admin-font-mono);"><?= number_format($tableSizeMb, 2) ?> MB InnoDB</span>
        <span class="syslogs-muted">Streaming Export &amp; Flood-Protected Diagnostics</span>
      </div>
      <h1 class="syslogs-title">System Error Logs &amp; Forensics</h1>
    </div>

    <div style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
      <button type="button" onclick="copyShareableErrorSummary()" class="ts-btn ts-btn-primary ts-btn-sm" title="Copies a compact grouped report of all errors to paste in chat">
        📋 Copy Compact Summary
      </button>
      <a href="<?= url('/admin/system-logs/export?format=summary' . $exportQueryStr) ?>" class="ts-btn ts-btn-outline ts-btn-sm" style="color: #10b981; border-color: rgba(16,185,129,0.4);">
        📥 Summary Report (.md)
      </a>
      <a href="<?= url('/admin/system-logs/export?format=csv' . $exportQueryStr) ?>" class="ts-btn ts-btn-outline ts-btn-sm" style="color: #38bdf8; border-color: rgba(56,189,248,0.4);">
        📥 Stream Full CSV
      </a>
      <a href="<?= url('/admin/system-logs/export?format=json' . $exportQueryStr) ?>" class="ts-btn ts-btn-outline ts-btn-sm">
        📥 Stream JSON
      </a>
      <form action="<?= url('/admin/system-logs/resolve-all') ?>" method="POST" onsubmit="return confirm('Mark all unresolved system error logs as resolved?');" style="display: inline; margin: 0;">
        <button type="submit" class="ts-btn ts-btn-outline ts-btn-sm" style="color: #10b981; border-color: rgba(16,185,129,0.35);">
          ✓ Resolve All
        </button>
      </form>
      <button type="button" onclick="openSysLogPurgeModal()" class="ts-btn ts-btn-outline ts-btn-sm" style="color: #ef4444; border-color: rgba(239,68,68,0.35);">
        🧹 Smart Purge
      </button>
    </div>
  </div>

  <!-- Telemetry HUD Stats Grid -->
  <div class="admin-stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;">
    <div class="admin-stat-card" style="border-top: 3px solid #6366f1;">
      <div class="admin-stat-label">Total Error Events</div>
      <div class="admin-stat-value" style="color: var(--admin-text-main); font-family: var(--admin-font-mono);"><?= number_format($stats['total']) ?></div>
      <div class="syslogs-muted" style="margin-top: 0.25rem;">Footprint: <?= number_format($tableSizeMb, 2) ?> MB</div>
    </div>

    <div class="admin-stat-card" style="border-top: 3px solid #ef4444;">
      <div class="admin-stat-label">Unresolved Errors</div>
      <div class="admin-stat-value" style="color: #ef4444; font-family: var(--admin-font-mono);"><?= number_format($stats['unresolved']) ?></div>
      <div class="syslogs-muted" style="margin-top: 0.25rem;">Requiring review</div>
    </div>

    <div class="admin-stat-card" style="border-top: 3px solid #ec4899;">
      <div class="admin-stat-label">Fatal / Crash Level</div>
      <div class="admin-stat-value" style="color: #ec4899; font-family: var(--admin-font-mono);"><?= number_format($stats['fatal']) ?></div>
      <div class="syslogs-muted" style="margin-top: 0.25rem;">Critical terminations</div>
    </div>

    <div class="admin-stat-card" style="border-top: 3px solid #f59e0b;">
      <div class="admin-stat-label">Database Exceptions</div>
      <div class="admin-stat-value" style="color: #f59e0b; font-family: var(--admin-font-mono);"><?= number_format($stats['db_errors']) ?></div>
      <div class="syslogs-muted" style="margin-top: 0.25rem;">SQLState / PDO errors</div>
    </div>

    <div class="admin-stat-card" style="border-top: 3px solid #eab308;">
      <div class="admin-stat-label">Client JS Errors</div>
      <div class="admin-stat-value" style="color: #eab308; font-family: var(--admin-font-mono);"><?= number_format($stats['client_js']) ?></div>
      <div class="syslogs-muted" style="margin-top: 0.25rem;">Browser scripts</div>
    </div>

    <div class="admin-stat-card" style="border-top: 3px solid #94a3b8;">
      <div class="admin-stat-label">404 Routes</div>
      <div class="admin-stat-value" style="color: var(--admin-text-muted); font-family: var(--admin-font-mono);"><?= number_format($stats['not_found']) ?></div>
      <div class="syslogs-muted" style="margin-top: 0.25rem;">Missing endpoints</div>
    </div>
  </div>

  <!-- Top Recurring Error Groups (Compresses 11,867+ rows into actionable root causes!) -->
  <?php if (!empty($topErrorGroups)): ?>
    <details class="syslogs-panel" open>
      <summary style="cursor: pointer; display: flex; justify-content: space-between; align-items: center; gap: 1rem; list-style: none;">
        <div>
          <span class="ts-badge ts-badge-amber" style="font-size: 0.66rem; font-weight: 800; margin-right: 0.4rem;">ROOT CAUSE GROUPING</span>
          <strong style="color: var(--admin-text-main); font-size: 1rem;">Top Recurring Error Signatures (Across All <?= number_format($stats['total']) ?> Rows)</strong>
        </div>
        <span class="syslogs-muted">Click "Copy Compact Summary" above to share easily</span>
      </summary>

      <div style="margin-top: 1rem; border-top: 1px solid var(--admin-border-subtle);">
        <?php foreach ($topErrorGroups as $g): ?>
          <div class="syslogs-group-row">
            <div style="flex: 1; min-width: 260px;">
              <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap; margin-bottom: 0.25rem;">
                <span class="ts-badge ts-badge-pink" style="font-family: var(--admin-font-mono); font-weight: 800; font-size: 0.72rem;">
                  ×<?= number_format((int)$g['occurrences']) ?>
                </span>
                <span class="ts-badge ts-badge-cyan" style="font-size: 0.68rem; font-weight: 800;">
                  <?= htmlspecialchars($g['error_type'] ?? 'ERROR') ?>
                </span>
                <?php if (!empty($g['file'])): ?>
                  <span style="font-family: var(--admin-font-mono); font-size: 0.74rem; color: #38bdf8;">
                    <?= htmlspecialchars(basename((string)$g['file'])) ?>:<?= (int)($g['line'] ?? 0) ?>
                  </span>
                <?php endif; ?>
                <span class="syslogs-muted" style="font-size: 0.72rem;">Last: <?= htmlspecialchars($g['last_seen'] ?? '') ?></span>
              </div>
              <div style="color: var(--admin-text-main); font-size: 0.84rem; font-weight: 600; word-break: break-word;">
                <?= htmlspecialchars($g['msg_prefix'] ?? '') ?>
              </div>
            </div>

            <div style="display: flex; align-items: center; gap: 0.45rem; flex-shrink: 0;">
              <a href="<?= url('/admin/system-logs?type=' . urlencode((string)$g['error_type']) . '&q=' . urlencode(substr((string)$g['msg_prefix'], 0, 50))) ?>" class="ts-btn ts-btn-outline ts-btn-sm" style="font-size: 0.72rem;">
                🔍 Filter
              </a>
              <form action="<?= url('/admin/system-logs/delete-signature') ?>" method="POST" style="margin: 0;" onsubmit="return confirm('Delete all <?= number_format((int)$g['occurrences']) ?> duplicate rows matching this signature?');">
                <input type="hidden" name="error_type" value="<?= htmlspecialchars((string)$g['error_type']) ?>">
                <input type="hidden" name="msg_prefix" value="<?= htmlspecialchars((string)$g['msg_prefix']) ?>">
                <input type="hidden" name="file" value="<?= htmlspecialchars((string)($g['file'] ?? '')) ?>">
                <input type="hidden" name="line" value="<?= htmlspecialchars((string)($g['line'] ?? '')) ?>">
                <button type="submit" class="ts-btn ts-btn-outline ts-btn-sm" style="font-size: 0.72rem; color: #ef4444; border-color: rgba(239,68,68,0.35);">
                  🗑️ Delete All <?= number_format((int)$g['occurrences']) ?>
                </button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </details>
  <?php endif; ?>

  <!-- Filter & Search Bar -->
  <div class="syslogs-panel">
    <form action="<?= url('/admin/system-logs') ?>" method="GET" style="display: flex; gap: 0.75rem; flex-wrap: wrap; align-items: center;">
      <div style="flex: 1; min-width: 240px;">
        <input type="text" name="q" value="<?= htmlspecialchars($activeSearch) ?>" placeholder="🔍 Search error message, file, SQL, IP, or URI..." class="syslogs-input">
      </div>

      <div style="min-width: 190px;">
        <select name="type" onchange="this.form.submit()" class="syslogs-input">
          <option value="">All Error Types</option>
          <?php foreach ($distinctTypes as $dt): ?>
            <option value="<?= htmlspecialchars($dt['error_type']) ?>" <?= $activeType === $dt['error_type'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($dt['error_type']) ?> (<?= number_format((int)($dt['cnt'] ?? 0)) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div style="min-width: 150px;">
        <select name="status" onchange="this.form.submit()" class="syslogs-input">
          <option value="all" <?= $activeStatus === 'all' ? 'selected' : '' ?>>All Statuses</option>
          <option value="unresolved" <?= $activeStatus === 'unresolved' ? 'selected' : '' ?>>Unresolved Only</option>
          <option value="resolved" <?= $activeStatus === 'resolved' ? 'selected' : '' ?>>Resolved</option>
        </select>
      </div>

      <div style="min-width: 120px;">
        <select name="per_page" onchange="this.form.submit()" class="syslogs-input">
          <?php foreach ([25, 50, 100, 250] as $pp): ?>
            <option value="<?= $pp ?>" <?= $perPage === $pp ? 'selected' : '' ?>><?= $pp ?> / page</option>
          <?php endforeach; ?>
        </select>
      </div>

      <button type="submit" class="ts-btn ts-btn-primary ts-btn-sm">Filter</button>
      <?php if ($activeSearch !== '' || $activeType !== '' || $activeStatus !== 'all'): ?>
        <a href="<?= url('/admin/system-logs') ?>" class="ts-btn ts-btn-outline ts-btn-sm" style="color: #ef4444; border-color: rgba(239,68,68,0.35);">Reset</a>
      <?php endif; ?>
    </form>
  </div>

  <!-- Bulk Action Bar (Shown when checkboxes selected) -->
  <div id="sysLogsBulkBar" class="syslogs-bulk-bar">
    <div style="display: flex; align-items: center; gap: 0.65rem; font-size: 0.88rem; font-weight: 700;">
      <span id="sysLogsSelectedCount">0</span> error log(s) selected
    </div>
    <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
      <form id="bulkResolveSysLogsForm" action="<?= url('/admin/system-logs/bulk-resolve') ?>" method="POST" style="margin: 0;">
        <input type="hidden" name="ids" id="bulkResolveSysLogIds" value="">
        <button type="submit" class="ts-btn ts-btn-outline ts-btn-sm" style="color: #10b981; border-color: rgba(16,185,129,0.4);">
          ✓ Mark Selected Resolved
        </button>
      </form>
      <form id="bulkDeleteSysLogsForm" action="<?= url('/admin/system-logs/bulk-delete') ?>" method="POST" style="margin: 0;" onsubmit="return confirm('Permanently delete all selected error log entries?');">
        <input type="hidden" name="ids" id="bulkDeleteSysLogIds" value="">
        <button type="submit" class="ts-btn ts-btn-primary ts-btn-sm" style="background: #ef4444; border-color: #ef4444;">
          🗑️ Delete Selected
        </button>
      </form>
      <button type="button" onclick="clearSysLogSelection()" class="ts-btn ts-btn-outline ts-btn-sm">
        Clear
      </button>
    </div>
  </div>

  <!-- Detailed Error Table -->
  <div class="admin-table-wrap">
    <div style="padding: 0.9rem 1.25rem; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--admin-border-subtle); flex-wrap: wrap; gap: 0.5rem;">
      <div class="syslogs-muted">
        Showing <strong><?= count($logs) ?></strong> of <strong><?= number_format($filteredTotal) ?></strong> matching events (Page <?= $page ?> of <?= $totalPages ?>)
      </div>
      <div class="syslogs-muted">
        Tip: Check rows to bulk resolve or delete
      </div>
    </div>

    <div style="overflow-x: auto;">
      <table class="admin-table" id="errorLogsTable">
        <thead>
          <tr>
            <th style="width: 38px;">
              <input type="checkbox" id="selectAllSysLogs" class="syslogs-checkbox" onchange="toggleAllSysLogs(this)" title="Select All on Page">
            </th>
            <th style="width: 150px;">Error Type</th>
            <th>Error Message &amp; Source File</th>
            <th>Request &amp; Context</th>
            <th>Client, Device &amp; User</th>
            <th>Logged At</th>
            <th style="width: 155px; text-align: right;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!empty($logs)): ?>
            <?php foreach ($logs as $log): ?>
              <?php
                $rawType = trim((string)($log['error_type'] ?? ''));
                $displayType = !empty($rawType) ? $rawType : 'SYSTEM_ERROR';

                $isFatal = in_array($displayType, ['FATAL_ERROR', 'E_ERROR', 'E_COMPILE_ERROR'], true) || str_contains($displayType, 'FATAL');
                $isDb = str_contains($displayType, 'DATABASE') || str_contains($displayType, 'PDO') || str_contains($displayType, 'SQL') || str_contains($displayType, 'DB');
                $isWarning = in_array($displayType, ['E_WARNING', 'E_USER_WARNING'], true) || str_contains($displayType, 'WARN');
                $isNotice = in_array($displayType, ['E_NOTICE', 'E_USER_NOTICE', 'E_DEPRECATED'], true);
                $isResolved = (int)($log['resolved'] ?? 0) === 1;

                $locData = !empty($log['location_details']) ? @json_decode($log['location_details'], true) : null;
                $devData = !empty($log['device_details']) ? @json_decode($log['device_details'], true) : null;
                $userData = !empty($log['user_details']) ? @json_decode($log['user_details'], true) : null;
                $reqData = !empty($log['request_data']) ? @json_decode($log['request_data'], true) : null;

                $countryDisplay = $locData['country_name'] ?? 'Unknown';
                $browserDisplay = $devData['browser'] ?? 'Browser';
                $osDisplay = $devData['os'] ?? 'OS';

                $hasUser = !empty($log['user_id']) && (int)$log['user_id'] > 0;
                $usernameDisplay = $userData['username'] ?? ($log['fallback_username'] ?? null);
                $userRoleDisplay = $userData['role'] ?? ($log['fallback_role'] ?? 'member');

                $logPayload = [
                    'id' => (int)$log['id'],
                    'error_type' => $displayType,
                    'message' => $log['message'] ?? '',
                    'file' => $log['file'] ?? '',
                    'line' => (int)($log['line'] ?? 0),
                    'stack_trace' => $log['stack_trace'] ?? '',
                    'request_uri' => $log['request_uri'] ?? '/',
                    'request_method' => $log['request_method'] ?? 'GET',
                    'request_data' => $reqData ?: ($log['request_data'] ?? null),
                    'request_headers' => !empty($log['request_headers']) ? @json_decode($log['request_headers'], true) : null,
                    'user_id' => $log['user_id'] ? (int)$log['user_id'] : null,
                    'user_details' => $userData ?: ($hasUser ? ['username' => $usernameDisplay, 'role' => $userRoleDisplay, 'id' => (int)$log['user_id']] : null),
                    'ip_address' => $log['ip_address'] ?? '127.0.0.1',
                    'location_details' => $locData,
                    'device_details' => $devData,
                    'resolved' => $isResolved,
                    'created_at' => $log['created_at'] ?? ''
                ];
              ?>
              <tr style="<?= $isResolved ? 'opacity: 0.6;' : '' ?>">
                <td>
                  <input type="checkbox" class="syslogs-checkbox syslog-row-cb" value="<?= (int)$log['id'] ?>" onchange="updateSysLogSelection()">
                </td>

                <td>
                  <?php if ($isFatal): ?>
                    <span class="ts-badge ts-badge-red" style="font-size: 0.7rem; font-weight: 800;">💀 <?= htmlspecialchars($displayType) ?></span>
                  <?php elseif ($isDb): ?>
                    <span class="ts-badge ts-badge-amber" style="font-size: 0.7rem; font-weight: 800;">🗄️ <?= htmlspecialchars($displayType) ?></span>
                  <?php elseif ($isWarning): ?>
                    <span class="ts-badge ts-badge-amber" style="font-size: 0.7rem; font-weight: 700;">⚠️ <?= htmlspecialchars($displayType) ?></span>
                  <?php elseif ($isNotice): ?>
                    <span class="ts-badge ts-badge-cyan" style="font-size: 0.7rem; font-weight: 700;">ℹ️ <?= htmlspecialchars($displayType) ?></span>
                  <?php else: ?>
                    <span class="ts-badge ts-badge-indigo" style="font-size: 0.7rem; font-weight: 700;">⚡ <?= htmlspecialchars($displayType) ?></span>
                  <?php endif; ?>

                  <?php if ($isResolved): ?>
                    <div style="margin-top: 0.3rem;">
                      <span class="ts-badge ts-badge-green" style="font-size: 0.6rem; font-weight: 800;">✓ RESOLVED</span>
                    </div>
                  <?php endif; ?>
                </td>

                <td>
                  <div class="syslogs-msg-text"><?= htmlspecialchars($log['message']) ?></div>
                  <?php if (!empty($log['file'])): ?>
                    <div style="font-size: 0.74rem; color: #38bdf8; font-family: var(--admin-font-mono); margin-top: 0.25rem;">
                      📄 <?= htmlspecialchars(basename($log['file'])) ?><?= $log['line'] ? ':' . (int)$log['line'] : '' ?>
                    </div>
                  <?php endif; ?>
                </td>

                <td>
                  <div style="font-family: var(--admin-font-mono); font-size: 0.76rem;">
                    <span class="ts-badge ts-badge-green" style="font-size: 0.65rem; font-weight: 800;"><?= htmlspecialchars($log['request_method'] ?? 'GET') ?></span>
                    <span class="syslogs-uri-text"><?= htmlspecialchars($log['request_uri'] ?? '/') ?></span>
                  </div>
                </td>

                <td style="font-size: 0.76rem;">
                  <div style="font-family: var(--admin-font-mono);">
                    <span style="color: #38bdf8; font-weight: 600;"><?= htmlspecialchars($log['ip_address'] ?? '127.0.0.1') ?></span>
                    <span class="syslogs-muted" style="margin-left: 0.35rem;"><?= htmlspecialchars($countryDisplay) ?></span>
                  </div>
                  <div class="syslogs-device-text">🖥️ <?= htmlspecialchars($browserDisplay) ?> &bull; <?= htmlspecialchars($osDisplay) ?></div>
                  <?php if ($hasUser): ?>
                    <div style="margin-top: 0.2rem;">
                      <span class="ts-badge ts-badge-indigo" style="font-size: 0.64rem;">👤 <?= htmlspecialchars($usernameDisplay ?: 'User #' . (int)$log['user_id']) ?></span>
                    </div>
                  <?php endif; ?>
                </td>

                <td style="font-size: 0.76rem; font-family: var(--admin-font-mono); white-space: nowrap;">
                  <?= \App\Core\DateHelper::renderTwoLines($log['created_at']) ?>
                </td>

                <td style="text-align: right; white-space: nowrap;">
                  <div style="display: inline-flex; gap: 0.35rem; justify-content: flex-end;">
                    <button type="button"
                            data-log="<?= htmlspecialchars(json_encode($logPayload, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP), ENT_QUOTES, 'UTF-8') ?>"
                            onclick="openFullErrorInspector(this)"
                            class="ts-btn ts-btn-outline ts-btn-sm"
                            style="font-size: 0.72rem; padding: 0.25rem 0.55rem; color: #38bdf8;">
                      🔍 Inspect
                    </button>
                    <?php if (!$isResolved): ?>
                      <form action="<?= url('/admin/system-logs/resolve/' . $log['id']) ?>" method="POST" style="display: inline; margin: 0;">
                        <button type="submit" class="ts-btn ts-btn-outline ts-btn-sm" style="font-size: 0.72rem; padding: 0.25rem 0.45rem; color: #10b981;" title="Mark Resolved">✓</button>
                      </form>
                    <?php endif; ?>
                    <form action="<?= url('/admin/system-logs/delete/' . $log['id']) ?>" method="POST" onsubmit="return confirm('Permanently delete this error log entry?');" style="display: inline; margin: 0;">
                      <button type="submit" class="ts-btn ts-btn-outline ts-btn-sm" style="font-size: 0.72rem; padding: 0.25rem 0.45rem; color: #ef4444;" title="Delete Record">🗑️</button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr>
              <td colspan="7" style="text-align: center; padding: 3.5rem;">
                <div style="font-size: 2.2rem; margin-bottom: 0.5rem;">🎉</div>
                <div style="font-size: 1.1rem; color: #10b981; font-weight: 700;">Zero Runtime Errors Found!</div>
                <div class="syslogs-muted" style="margin-top: 0.25rem;">All application systems and query handlers are running cleanly.</div>
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <?php if ($totalPages > 1): ?>
      <div class="syslogs-pagination">
        <div class="syslogs-muted">
          Page <strong><?= $page ?></strong> of <strong><?= $totalPages ?></strong> &bull; <?= number_format($filteredTotal) ?> matching records
        </div>
        <div style="display: flex; gap: 0.45rem; flex-wrap: wrap;">
          <?php
            $qBase = $_GET;
            $qBase['page'] = 1;
            $firstUrl = url('/admin/system-logs') . '?' . http_build_query($qBase);
            $qBase['page'] = max(1, $page - 1);
            $prevUrl = url('/admin/system-logs') . '?' . http_build_query($qBase);
            $qBase['page'] = min($totalPages, $page + 1);
            $nextUrl = url('/admin/system-logs') . '?' . http_build_query($qBase);
            $qBase['page'] = $totalPages;
            $lastUrl = url('/admin/system-logs') . '?' . http_build_query($qBase);
          ?>
          <?php if ($page > 1): ?>
            <a href="<?= $firstUrl ?>" class="ts-btn ts-btn-outline ts-btn-sm">&laquo; First</a>
            <a href="<?= $prevUrl ?>" class="ts-btn ts-btn-outline ts-btn-sm">&larr; Prev</a>
          <?php endif; ?>
          <?php if ($page < $totalPages): ?>
            <a href="<?= $nextUrl ?>" class="ts-btn ts-btn-outline ts-btn-sm">Next &rarr;</a>
            <a href="<?= $lastUrl ?>" class="ts-btn ts-btn-outline ts-btn-sm">Last &raquo;</a>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>
</div>

<!-- Smart Purge Modal -->
<div id="sysLogPurgeModal" class="admin-modal-overlay" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.75); backdrop-filter: blur(6px); z-index: 99999; align-items: center; justify-content: center; padding: 1.5rem;" onclick="if(event.target === this) closeSysLogPurgeModal();">
  <div class="audit-inspector-box" style="max-width: 480px; width: 100%; padding: 1.5rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.85rem;">
      <h3 style="margin: 0; color: #ef4444; font-family: 'Outfit', sans-serif; font-weight: 800;">🧹 Smart Error Logs Purge</h3>
      <button type="button" onclick="closeSysLogPurgeModal()" class="ts-btn ts-btn-outline ts-btn-sm">✕</button>
    </div>
    <p class="syslogs-muted" style="margin: 0 0 1.1rem 0;">
      Reclaim database storage cleanly (currently <?= number_format($tableSizeMb, 2) ?> MB across <?= number_format($stats['total']) ?> rows). Automatically runs <code>OPTIMIZE TABLE</code> afterward.
    </p>
    <form action="<?= url('/admin/system-logs/purge') ?>" method="POST">
      <div style="margin-bottom: 1.25rem;">
        <label class="admin-modal-label">Purge Scope</label>
        <select name="purge_mode" class="admin-modal-input">
          <option value="resolved">Delete Resolved Logs Only</option>
          <option value="not_found_404">Delete All 404 Not Found Noise</option>
          <option value="warnings_notices">Delete All PHP Warnings &amp; Notices</option>
          <option value="7_days">Delete Logs Older Than 7 Days</option>
          <option value="30_days">Delete Logs Older Than 30 Days</option>
          <option value="all">Truncate ALL Error Logs (Reclaim Full Storage)</option>
        </select>
      </div>
      <div style="display: flex; justify-content: flex-end; gap: 0.65rem;">
        <button type="button" onclick="closeSysLogPurgeModal()" class="ts-btn ts-btn-outline ts-btn-sm">Cancel</button>
        <button type="submit" class="ts-btn ts-btn-primary ts-btn-sm" style="background: #ef4444; border-color: #ef4444;">Confirm Purge</button>
      </div>
    </form>
  </div>
</div>

<!-- Forensic Inspector Modal -->
<div id="errorInspectorModal" class="admin-modal-overlay" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.82); backdrop-filter: blur(8px); z-index: 99999; align-items: center; justify-content: center; padding: 1.5rem;" onclick="if(event.target === this) closeErrorInspector();">
  <div class="audit-inspector-box inspector-error" style="max-width: 980px; width: 100%; max-height: 90vh;">
    <div class="audit-inspector-header">
      <div>
        <div style="display: flex; align-items: center; gap: 0.6rem; margin-bottom: 0.35rem; flex-wrap: wrap;">
          <span id="modalErrorTypeBadge" class="ts-badge ts-badge-red" style="font-size: 0.8rem; font-weight: 800; text-transform: uppercase;"></span>
          <span id="modalFileLocation" style="font-size: 0.8rem; color: #38bdf8; font-family: var(--admin-font-mono);"></span>
          <span id="modalLoggedTime" style="font-size: 0.75rem; color: var(--admin-text-muted); font-family: var(--admin-font-mono);"></span>
        </div>
        <h3 id="modalErrorMessage" style="color: #f87171; font-size: 1.02rem; margin: 0; line-height: 1.45; word-break: break-word; font-family: 'Outfit', sans-serif;"></h3>
      </div>
      <button type="button" onclick="closeErrorInspector()" style="background: transparent; border: none; color: var(--admin-text-muted); font-size: 1.4rem; cursor: pointer;">✕</button>
    </div>

    <div class="audit-inspector-tabs">
      <button type="button" class="inspector-tab-btn active" onclick="switchInspectorTab('tab-trace')" id="tabBtn-trace">💥 Trace</button>
      <button type="button" class="inspector-tab-btn" onclick="switchInspectorTab('tab-request')" id="tabBtn-request">🌐 Request</button>
      <button type="button" class="inspector-tab-btn" onclick="switchInspectorTab('tab-headers')" id="tabBtn-headers">📋 Headers</button>
      <button type="button" class="inspector-tab-btn" onclick="switchInspectorTab('tab-device')" id="tabBtn-device">💻 Device &amp; Geo</button>
      <button type="button" class="inspector-tab-btn" onclick="switchInspectorTab('tab-user')" id="tabBtn-user">👤 User</button>
    </div>

    <div class="audit-inspector-body">
      <div id="panel-tab-trace" class="inspector-panel active">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
          <label style="font-size: 0.82rem; font-weight: 700; color: var(--admin-text-main); text-transform: uppercase;">Call Stack Execution Trail</label>
          <button type="button" onclick="copyTraceToClipboard()" class="ts-btn ts-btn-outline ts-btn-sm" style="font-size: 0.72rem;">📋 Copy Trace</button>
        </div>
        <pre id="modalErrorTrace" class="audit-inspector-code"></pre>
      </div>

      <div id="panel-tab-request" class="inspector-panel" style="display: none;">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; margin-bottom: 1rem;">
          <div class="audit-inspector-card">
            <div class="syslogs-muted">HTTP Method</div>
            <div id="modalReqMethod" style="font-size: 1rem; font-weight: 800; color: #10b981; font-family: var(--admin-font-mono);"></div>
          </div>
          <div class="audit-inspector-card">
            <div class="syslogs-muted">Request URI</div>
            <div id="modalReqUri" style="font-size: 0.9rem; font-weight: 700; color: #38bdf8; font-family: var(--admin-font-mono); word-break: break-all;"></div>
          </div>
        </div>
        <pre id="modalReqPayload" class="audit-inspector-code"></pre>
      </div>

      <div id="panel-tab-headers" class="inspector-panel" style="display: none;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
          <label style="font-size: 0.82rem; font-weight: 700; color: var(--admin-text-main);">Captured Request Headers</label>
          <button type="button" onclick="copyHeadersToClipboard()" class="ts-btn ts-btn-outline ts-btn-sm" style="font-size: 0.72rem;">📋 Copy Headers</button>
        </div>
        <div class="audit-inspector-card" style="padding: 0; max-height: 400px; overflow-y: auto;">
          <table class="admin-table" style="margin: 0; font-size: 0.8rem;">
            <thead><tr><th style="width: 220px;">Header</th><th>Value</th></tr></thead>
            <tbody id="modalHeadersBody"></tbody>
          </table>
        </div>
      </div>

      <div id="panel-tab-device" class="inspector-panel" style="display: none;">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; margin-bottom: 1rem;">
          <div class="audit-inspector-card">
            <div class="syslogs-muted">Client IP &amp; Geo</div>
            <div id="modalClientIp" style="font-size: 1rem; font-weight: 800; color: #38bdf8; font-family: var(--admin-font-mono);"></div>
            <div id="modalLocationName" style="font-size: 0.84rem; color: #10b981; font-weight: 600;"></div>
            <div id="modalRegionCity" class="syslogs-muted"></div>
          </div>
          <div class="audit-inspector-card">
            <div class="syslogs-muted">Operating System</div>
            <div id="modalDeviceOs" style="font-size: 1rem; font-weight: 800; color: var(--admin-text-main);"></div>
            <div id="modalDeviceType" style="font-size: 0.8rem; color: #a855f7; font-weight: 600;"></div>
          </div>
          <div class="audit-inspector-card">
            <div class="syslogs-muted">Browser</div>
            <div id="modalDeviceBrowser" style="font-size: 1rem; font-weight: 800; color: #38bdf8;"></div>
            <div id="modalBrowserVersion" class="syslogs-muted"></div>
          </div>
        </div>
        <pre id="modalRawUserAgent" class="audit-inspector-code"></pre>
      </div>

      <div id="panel-tab-user" class="inspector-panel" style="display: none;">
        <div id="modalUserContainer"></div>
      </div>
    </div>

    <div class="audit-inspector-footer">
      <button type="button" onclick="copyFullForensicJson()" class="ts-btn ts-btn-outline ts-btn-sm" style="color: #38bdf8;">📋 Copy Forensic JSON</button>
      <button type="button" onclick="closeErrorInspector()" class="ts-btn ts-btn-primary ts-btn-sm">Close</button>
    </div>
  </div>
</div>

<script>
const SHAREABLE_SUMMARY_TEXT = <?= json_encode($shareableSummaryText, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
let currentInspectedLog = null;

function copyShareableErrorSummary() {
  navigator.clipboard.writeText(SHAREABLE_SUMMARY_TEXT || 'No errors recorded.').then(function() {
    if (typeof showToast === 'function') {
      showToast('Compact error summary copied! Paste it directly in chat.', 'success');
    } else {
      alert('Compact error summary copied to clipboard!');
    }
  });
}

function toggleAllSysLogs(master) {
  document.querySelectorAll('.syslog-row-cb').forEach(function(cb) {
    cb.checked = master.checked;
  });
  updateSysLogSelection();
}

function updateSysLogSelection() {
  var checked = Array.from(document.querySelectorAll('.syslog-row-cb:checked')).map(function(cb) { return cb.value; });
  var bar = document.getElementById('sysLogsBulkBar');
  var countEl = document.getElementById('sysLogsSelectedCount');
  var delInput = document.getElementById('bulkDeleteSysLogIds');
  var resInput = document.getElementById('bulkResolveSysLogIds');

  if (countEl) countEl.textContent = checked.length;
  if (delInput) delInput.value = checked.join(',');
  if (resInput) resInput.value = checked.join(',');
  if (bar) bar.classList.toggle('is-visible', checked.length > 0);
}

function clearSysLogSelection() {
  var master = document.getElementById('selectAllSysLogs');
  if (master) master.checked = false;
  document.querySelectorAll('.syslog-row-cb').forEach(function(cb) { cb.checked = false; });
  updateSysLogSelection();
}

function openSysLogPurgeModal() {
  var m = document.getElementById('sysLogPurgeModal');
  if (m) m.style.display = 'flex';
}
function closeSysLogPurgeModal() {
  var m = document.getElementById('sysLogPurgeModal');
  if (m) m.style.display = 'none';
}

function openFullErrorInspector(btn) {
  try {
    var rawData = btn.getAttribute('data-log');
    if (!rawData) return;
    var log = JSON.parse(rawData);
    currentInspectedLog = log;

    var typeBadge = document.getElementById('modalErrorTypeBadge');
    typeBadge.innerText = log.error_type || 'SYSTEM_ERROR';
    document.getElementById('modalErrorMessage').innerText = log.message || 'Exception occurred';
    document.getElementById('modalFileLocation').innerText = log.file ? ('📄 ' + log.file.split(/[\\/]/).pop() + ':' + log.line) : 'Source Unknown';
    document.getElementById('modalLoggedTime').innerText = '🕒 ' + (log.created_at || '');
    document.getElementById('modalErrorTrace').innerText = log.stack_trace || 'No stack trace recorded.';
    document.getElementById('modalReqMethod').innerText = log.request_method || 'GET';
    document.getElementById('modalReqUri').innerText = log.request_uri || '/';

    var payloadText = 'No request payload captured.';
    if (log.request_data) {
      payloadText = (typeof log.request_data === 'string') ? log.request_data : JSON.stringify(log.request_data, null, 2);
    }
    document.getElementById('modalReqPayload').innerText = payloadText;

    var headersBody = document.getElementById('modalHeadersBody');
    headersBody.innerHTML = '';
    var headersObj = log.request_headers;
    if (typeof headersObj === 'string') {
      try { headersObj = JSON.parse(headersObj); } catch(e) { headersObj = null; }
    }
    if (headersObj && Object.keys(headersObj).length > 0) {
      Object.entries(headersObj).forEach(function(entry) {
        var tr = document.createElement('tr');
        tr.innerHTML = '<td style="font-family:var(--admin-font-mono);color:#38bdf8;font-weight:700;">' + escapeHtml(entry[0]) + '</td>' +
                       '<td style="font-family:var(--admin-font-mono);word-break:break-all;">' + escapeHtml(String(entry[1])) + '</td>';
        headersBody.appendChild(tr);
      });
    } else {
      headersBody.innerHTML = '<tr><td colspan="2" style="text-align:center;padding:1.25rem;">No headers captured.</td></tr>';
    }

    var loc = log.location_details || {};
    var dev = log.device_details || {};
    document.getElementById('modalClientIp').innerText = log.ip_address || '127.0.0.1';
    document.getElementById('modalLocationName').innerText = loc.country_name || 'Unknown';
    document.getElementById('modalRegionCity').innerText = [loc.city, loc.region, loc.timezone].filter(Boolean).join(' • ') || 'N/A';
    document.getElementById('modalDeviceOs').innerText = dev.os || 'Unknown OS';
    document.getElementById('modalDeviceType').innerText = dev.device_type || 'Desktop';
    document.getElementById('modalDeviceBrowser').innerText = dev.browser || 'Unknown Browser';
    document.getElementById('modalBrowserVersion').innerText = dev.browser_version ? ('v' + dev.browser_version) : '';
    document.getElementById('modalRawUserAgent').innerText = dev.raw_user_agent || 'Not recorded';

    var userWrap = document.getElementById('modalUserContainer');
    var u = log.user_details;
    if (log.user_id && log.user_id > 0) {
      var uname = (u && u.username) ? u.username : ('User #' + log.user_id);
      userWrap.innerHTML = '<div class="audit-inspector-card"><strong>' + escapeHtml(uname) + '</strong> (ID #' + log.user_id + ')</div>';
    } else {
      userWrap.innerHTML = '<div class="audit-inspector-card">Unauthenticated Guest Visitor &bull; IP: ' + escapeHtml(log.ip_address || '127.0.0.1') + '</div>';
    }

    switchInspectorTab('tab-trace');
    document.getElementById('errorInspectorModal').style.display = 'flex';
  } catch (err) {
    console.error('Inspector error:', err);
  }
}

function closeErrorInspector() {
  document.getElementById('errorInspectorModal').style.display = 'none';
}

function switchInspectorTab(tabId) {
  document.querySelectorAll('.inspector-tab-btn').forEach(function(btn) { btn.classList.remove('active'); });
  document.querySelectorAll('.inspector-panel').forEach(function(p) { p.style.display = 'none'; p.classList.remove('active'); });
  var activeBtn = document.getElementById('tabBtn-' + tabId.replace('tab-', ''));
  if (activeBtn) activeBtn.classList.add('active');
  var panel = document.getElementById('panel-' + tabId);
  if (panel) { panel.style.display = 'block'; panel.classList.add('active'); }
}

function copyTraceToClipboard() {
  if (!currentInspectedLog) return;
  navigator.clipboard.writeText(currentInspectedLog.stack_trace || '');
}
function copyHeadersToClipboard() {
  if (!currentInspectedLog) return;
  var h = currentInspectedLog.request_headers;
  navigator.clipboard.writeText(typeof h === 'string' ? h : JSON.stringify(h, null, 2));
}
function copyFullForensicJson() {
  if (!currentInspectedLog) return;
  navigator.clipboard.writeText(JSON.stringify(currentInspectedLog, null, 2));
}
function escapeHtml(str) {
  if (!str) return '';
  return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#039;');
}

document.addEventListener('keydown', function(e) {
  if (e.key === 'Escape') {
    closeErrorInspector();
    closeSysLogPurgeModal();
  }
});
</script>

<?php require __DIR__ . '/../layouts/admin_footer.php'; ?>
