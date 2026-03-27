@extends('layouts.app')

@section('content')
    <style>
        .container { max-width: 100% !important; padding: 10px !important; }
        .topbar { margin-bottom: 10px !important; }
        .ide-wrapper { border:1px solid #dbe3ef; border-radius:12px; overflow:hidden; background:#ffffff; color:#0f172a; min-height:78vh; box-shadow:0 8px 24px rgba(15,23,42,0.06); }
        .ide-topbar { display:flex; gap:8px; align-items:center; padding:12px; background:#f8fafc; border-bottom:1px solid #dbe3ef; flex-wrap:nowrap; overflow-x:auto; }
        .ide-topbar .field { min-width:200px; flex:1; }
        .ide-topbar label { color:#64748b; font-size:12px; }
        .ide-topbar input { background:#fff; color:#0f172a; border:1px solid #cbd5e1; margin-bottom:0; }
        .branch-inline {
            display:inline-flex;
            align-items:center;
            gap:6px;
            flex-shrink:0;
        }
        .branch-inline label {
            margin:0;
            white-space:nowrap;
        }
        .branch-value {
            display:inline-block;
            color:#0f172a;
            font-weight:600;
            padding:0;
            width:auto;
            max-width:none;
            min-width:0;
            white-space:nowrap;
            line-height:1.2;
        }
        .ide-layout { display:grid; grid-template-columns:48px 320px minmax(0,1fr); min-height:68vh; }
        .ide-activity { background:#f8fafc; border-right:1px solid #dbe3ef; display:flex; flex-direction:column; align-items:center; padding:8px 4px; gap:8px; }
        .ide-activity button { width:38px; height:38px; border-radius:8px; border:1px solid #d0d9e8; background:#fff; color:#475569; cursor:pointer; font-weight:600; font-size:12px; }
        .ide-activity button.active { background:#e0ecff; border-color:#93c5fd; color:#1d4ed8; }
        .ide-sidebar { border-right:1px solid #dbe3ef; background:#fcfdff; display:flex; flex-direction:column; min-height:0; }
        .ide-sidebar-header {
            padding:10px 12px;
            border-bottom:1px solid #e2e8f0;
            font-size:12px;
            letter-spacing:.08em;
            color:#64748b;
            text-transform:uppercase;
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:8px;
        }
        .ide-sidebar-header-actions { display:flex; gap:6px; }
        .ide-sidebar-header-actions button {
            border:1px solid #cbd5e1;
            background:#fff;
            color:#475569;
            border-radius:6px;
            font-size:11px;
            padding:3px 6px;
            cursor:pointer;
        }
        .ide-sidebar-search { padding:10px; border-bottom:1px solid #e2e8f0; }
        .ide-sidebar-search input { margin:0; background:#fff; color:#0f172a; border:1px solid #cbd5e1; }
        .ide-tree { padding:6px 0; overflow:auto; min-height:0; flex:1; }
        .tree-row { display:flex; align-items:center; gap:6px; padding:5px 10px; font-size:13px; color:#334155; cursor:pointer; user-select:none; }
        .tree-row:hover { background:#f1f5f9; }
        .tree-row.active { background:#dbeafe; color:#1e3a8a; }
        .tree-caret {
            width:12px;
            color:#64748b;
            text-align:center;
            font-size:10px;
            line-height:1;
            transition:transform .12s ease;
            transform-origin:center;
        }
        .tree-caret.expanded { transform:rotate(90deg); }
        .tree-icon {
            width:16px;
            text-align:center;
            color:#64748b;
            font-size:12px;
            line-height:1;
        }
        .tree-icon.folder { color:#1d4ed8; }
        .tree-icon.file { color:#64748b; }
        .tree-name { white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .ide-main { display:grid; grid-template-rows:auto minmax(0,1fr) auto; min-height:0; }
        .ide-tabs { display:flex; overflow:auto; background:#f8fafc; border-bottom:1px solid #dbe3ef; }
        .ide-tab { display:flex; align-items:center; gap:6px; color:#475569; padding:10px 12px; border-right:1px solid #dbe3ef; font-size:13px; cursor:pointer; white-space:nowrap; }
        .ide-tab.active { background:#fff; color:#0f172a; font-weight:600; }
        /* VS Code–style: filled circle = unsaved (not yet written to local storage) */
        .ide-tab-dot {
            display:inline-block;
            width:8px;
            height:8px;
            border-radius:50%;
            background:#0f172a;
            flex-shrink:0;
            vertical-align:middle;
            margin-right:6px;
        }
        .ide-tab-staged { color:#2563eb; font-weight:700; font-size:11px; }
        .tree-row-file-flat { padding-left:10px !important; }
        .tree-row-file-flat .tree-name { flex:1; min-width:0; }
        .tree-row-actions { margin-left:auto; display:flex; align-items:center; gap:6px; }
        .file-state-chip {
            border:1px solid #cbd5e1;
            border-radius:999px;
            font-size:10px;
            padding:2px 7px;
            background:#fff;
            color:#475569;
            line-height:1.2;
        }
        .file-state-chip.staged { border-color:#93c5fd; background:#eff6ff; color:#1d4ed8; }
        .file-state-chip.changed { border-color:#fcd34d; background:#fffbeb; color:#92400e; }
        .file-inline-action {
            border:1px solid #cbd5e1;
            border-radius:6px;
            background:#fff;
            color:#334155;
            font-size:14px;
            font-weight:700;
            width:24px;
            height:24px;
            padding:0;
            line-height:22px;
            text-align:center;
            cursor:pointer;
        }
        .file-inline-action:hover { border-color:#93c5fd; color:#1d4ed8; }
        .diff-section-title {
            font-size:11px;
            font-weight:700;
            color:#475569;
            padding:8px 10px 4px;
            text-transform:uppercase;
            letter-spacing:.04em;
        }
        .diff-section-title-row {
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:8px;
            padding:8px 10px 4px;
        }
        .diff-section-title-row .diff-section-title { padding:0; }
        .diff-section-action {
            border:1px solid #cbd5e1;
            border-radius:6px;
            background:#fff;
            color:#334155;
            font-size:11px;
            padding:2px 8px;
            line-height:1.4;
            cursor:pointer;
        }
        .diff-section-action:hover { border-color:#93c5fd; color:#1d4ed8; }
        .diff-section-action.stage-all {
            border-color:#86efac;
            background:#f0fdf4;
            color:#166534;
        }
        .diff-section-action.stage-all:hover {
            border-color:#22c55e;
            background:#dcfce7;
            color:#14532d;
        }
        .diff-section-action.unstage-all {
            border-color:#fca5a5;
            background:#fef2f2;
            color:#991b1b;
        }
        .diff-section-action.unstage-all:hover {
            border-color:#ef4444;
            background:#fee2e2;
            color:#7f1d1d;
        }
        .ide-file-state { font-size:11px; opacity:0.95; max-width:42%; text-align:center; }
        .ide-editor-stage { min-height:0; }
        .ide-pane { height:100%; }
        .hidden { display:none !important; }
        .ide-status { display:flex; justify-content:space-between; align-items:center; gap:8px; padding:7px 10px; background:#2563eb; color:#eff6ff; font-size:12px; flex-wrap:wrap; }
        .ide-actions { margin-left:auto; display:flex; gap:8px; flex-wrap:nowrap; align-items:center; }
        .ide-actions .btn, .ide-actions button { padding:8px 10px; }
        .commit-inline { display:inline-flex; align-items:center; gap:6px; }
        .commit-inline label { color:#64748b; font-size:12px; margin:0; white-space:nowrap; }
        .commit-inline input {
            margin:0;
            min-width:220px;
            max-width:260px;
            background:#fff;
            color:#0f172a;
            border:1px solid #cbd5e1;
            height:36px;
        }
        .staged-pill {
            display:inline-flex;
            align-items:center;
            justify-content:center;
            min-width:72px;
            padding:8px 10px;
            border-radius:8px;
            border:1px solid #cbd5e1;
            background:#fff;
            color:#334155;
            font-size:12px;
            font-weight:600;
        }
        .staged-pill.active {
            border-color:#93c5fd;
            background:#eff6ff;
            color:#1d4ed8;
        }
        .action-indicators {
            display:flex;
            gap:8px;
            align-items:center;
            flex-wrap:wrap;
            padding:8px 12px;
            border-bottom:1px solid #e2e8f0;
            background:#f8fafc;
        }
        .action-badge {
            display:inline-flex;
            align-items:center;
            gap:6px;
            border:1px solid #cbd5e1;
            border-radius:999px;
            padding:4px 10px;
            background:#fff;
            color:#475569;
            font-size:11px;
            line-height:1;
            transition:all .15s ease;
        }
        .action-badge .mark { font-weight:700; }
        .action-badge.pending { border-color:#93c5fd; color:#1d4ed8; background:#eff6ff; }
        .action-badge.ok { border-color:#86efac; color:#166534; background:#f0fdf4; }
        .action-badge.error { border-color:#fca5a5; color:#991b1b; background:#fef2f2; }
        .ide-hint { color:#64748b; font-size:12px; }
        .ide-wrapper.fullscreen {
            position: fixed;
            inset: 0;
            z-index: 9999;
            border-radius: 0;
            min-height: 100vh;
        }
        .ide-wrapper.fullscreen .ide-layout { min-height: calc(100vh - 66px); }
        @media (max-width: 1100px) {
            .ide-layout { grid-template-columns:40px 1fr; }
            .ide-sidebar { position:relative; z-index:2; }
            .ide-main { grid-column:1 / span 2; }
        }
    </style>

    <div class="card" style="margin-bottom:10px; padding:8px 12px;">
        <div class="muted" style="font-size:13px;">
            <strong>{{ $project->name }}</strong>
            <span style="margin:0 6px;">|</span>
            <span>{{ $project->repository_full_name ?: 'Repository not configured' }}</span>
            @if (! empty($local_git_mirror_path))
                <span style="margin:0 6px;">|</span>
                <span>Dir: <code>{{ $local_git_mirror_path }}</code></span>
            @endif
            <span style="margin:0 6px;">|</span>
            <span>Git: <strong>{{ ! empty($local_git_mirror_configured) ? 'ON' : 'OFF' }}</strong></span>
        </div>
    </div>

    <div class="ide-wrapper">
        <div class="ide-topbar">
            <div class="branch-inline">
                <label>Branch (Locked)</label>
                <span id="branchDisplay" class="branch-value" title="{{ $branch }}">{{ \Illuminate\Support\Str::limit($branch, 25, '...') }}</span>
                <input id="branchInput" value="{{ $branch }}" type="hidden" />
            </div>
            <div class="ide-actions">
                <span id="stagedPill" class="staged-pill">Staged: 0</span>
                <button id="saveLocalBtn" type="button" class="btn secondary">Save</button>
                <button id="loadBtn" type="button" class="btn secondary">Reload</button>
                <button id="toggleDiffBtn" type="button" class="btn secondary">Diff</button>
                <span style="display:inline-block; width:10px;"></span>
                <div class="commit-inline">
                    <label for="commitMessage">Commit Message</label>
                    <input id="commitMessage" value="chore(editor): update file from OnlineIT editor" />
                </div>
                <button id="commitBtn" type="button">Commit</button>
                <button id="pushBtn" type="button" class="btn secondary">Push</button>
                <span style="display:inline-block; width:10px;"></span>
                <button id="aiAssistBtn" type="button" class="btn secondary">AI Assist (Soon)</button>
                <button id="fullscreenBtn" type="button" class="btn secondary">Fullscreen</button>
                <a class="btn secondary" href="{{ route('projects.show', $project) }}">Back</a>
            </div>
        </div>
        <div class="action-indicators">
            <span id="actionLoad" class="action-badge"><span class="mark">•</span>Reload: idle</span>
            <span id="actionSave" class="action-badge"><span class="mark">•</span>Save: idle</span>
            <span id="actionStage" class="action-badge"><span class="mark">•</span>Stage: idle</span>
            <span id="actionCommit" class="action-badge"><span class="mark">•</span>Commit: idle</span>
            <span id="actionPush" class="action-badge"><span class="mark">•</span>Push: idle</span>
        </div>

        <div class="ide-layout">
            <div class="ide-activity">
                <button id="activityExplorer" class="active" title="Explorer">EX</button>
                <button id="activityDiff" title="Diff">DF</button>
                <button id="activityAi" title="AI">AI</button>
            </div>

            <div class="ide-sidebar" id="sidebarPanel">
                <div class="ide-sidebar-header">
                    <span id="sidebarTitle">Explorer</span>
                    <div class="ide-sidebar-header-actions" id="treeActions">
                        <button id="collapseAllBtn" type="button">Collapse</button>
                        <button id="expandAllBtn" type="button">Expand</button>
                    </div>
                </div>
                <div class="ide-sidebar-search">
                    <input id="searchInput" placeholder="Filter files..." />
                </div>
                <div id="treeContainer" class="ide-tree"></div>
                <div id="aiPanel" class="ide-tree hidden" style="padding:10px;">
                    <div class="ide-hint">AI panel is ready for Claude integration.</div>
                    <div class="ide-hint" style="margin-top:8px;">Next: prompt, context selection, apply suggested diff.</div>
                </div>
            </div>

            <div class="ide-main">
                <div id="tabsBar" class="ide-tabs">
                    <div class="ide-tab active" data-path="">No file open</div>
                </div>
                <div class="ide-editor-stage">
                    <div id="editPane" class="ide-pane"></div>
                    <div id="diffPane" class="ide-pane hidden"></div>
                </div>
                <div class="ide-status">
                    <div id="statusLeft">Ready</div>
                    <div id="statusCenter" class="ide-file-state"></div>
                    <div id="statusRight">Ln 1, Col 1 | Working: 0 | Staged: 0</div>
                </div>
            </div>
        </div>
    </div>

    <script src="{{ asset('js/loader.min.js') }}"></script>
    <script>
        const csrfToken = @json(csrf_token());
        const routes = {
            tree: @json(route('projects.editor.tree', $project)),
            file: @json(route('projects.editor.file', $project)),
            save: @json(route('projects.editor.save', $project)),
            commit: @json(route('projects.editor.commit', $project)),
            gitStage: @json(route('projects.editor.git-stage', $project)),
            push: @json(route('projects.editor.push', $project)),
        };
        const projectId = @json($project->id);
        const localGitMirrorConfigured = @json((bool) ($local_git_mirror_configured ?? false));
        const localGitMirrorPath = @json($local_git_mirror_path ?? null);

        let editor;
        let diffEditor;
        let allFiles = [];
        let selectedPath = '';
        let openTabs = [];
        let modelsByPath = {};
        /** Staged snapshot (index) — same idea as `git add` */
        let stagedFiles = {};
        /** Working tree drafts vs last fetched HEAD — persisted; same idea as unsaved files on disk */
        let workingTree = {};
        let showDiff = false;
        let showChangedOnly = false;
        let collapsedFolders = new Set();
        let lastDiffOriginalModel = null;
        let lastDiffModifiedModel = null;
        let activeDiffContext = 'working';
        const ideWrapper = document.querySelector('.ide-wrapper');

        /** Last explicit Save baseline: workingTree[path] after Save, else HEAD (original). */
        function getLastSavedBaseline(path) {
            const m = modelsByPath[path];
            if (!m) return undefined;
            if (workingTree[path] !== undefined) return workingTree[path];
            return m.original;
        }

        function isFileDirty(path) {
            const m = modelsByPath[path];
            if (!m) return false;
            return m.modified.getValue() !== getLastSavedBaseline(path);
        }

        function workspaceStorageKey() {
            const branch = document.getElementById('branchInput')?.value || 'unknown';
            return `editor_workspace_${projectId}_${branch}`;
        }

        function legacyStagedStorageKey() {
            const branch = document.getElementById('branchInput')?.value || 'unknown';
            return `editor_staged_${projectId}_${branch}`;
        }

        function persistWorkspace() {
            try {
                localStorage.setItem(workspaceStorageKey(), JSON.stringify({
                    workingTree,
                    staged: stagedFiles,
                }));
            } catch (e) {
                // Ignore storage quota errors.
            }
        }

        function restoreWorkspace() {
            workingTree = {};
            stagedFiles = {};
            try {
                const raw = localStorage.getItem(workspaceStorageKey());
                if (raw) {
                    const parsed = JSON.parse(raw);
                    if (parsed && typeof parsed === 'object') {
                        workingTree = (parsed.workingTree && typeof parsed.workingTree === 'object') ? parsed.workingTree : {};
                        stagedFiles = (parsed.staged && typeof parsed.staged === 'object') ? parsed.staged : {};
                    }
                }
                // Migrate old key (staged only)
                if (Object.keys(stagedFiles).length === 0) {
                    const legacy = localStorage.getItem(legacyStagedStorageKey());
                    if (legacy) {
                        const old = JSON.parse(legacy);
                        if (old && typeof old === 'object') {
                            stagedFiles = old;
                            persistWorkspace();
                        }
                    }
                }
            } catch (e) {
                workingTree = {};
                stagedFiles = {};
            }
        }

        function flushWorkingTreeForPath(path) {
            const m = modelsByPath[path];
            if (!m) return;
            const cur = m.modified.getValue();
            if (cur === m.original) {
                delete workingTree[path];
            } else {
                workingTree[path] = cur;
            }
            persistWorkspace();
            renderTabs();
            renderTree();
            updateCursorStatus();
            refreshActionState();
            updateFileStateIndicator();
        }

        function saveCurrentFileLocal() {
            if (!selectedPath || !modelsByPath[selectedPath]) {
                setActionBadge('Save', 'error', 'Save failed');
                setStatus('Open a file first.', true);
                return;
            }
            flushWorkingTreeForPath(selectedPath);
            setActionBadge('Save', 'ok', 'Saved local');
            setStatus('Saved locally — not staged yet.');
        }

        function updateFileStateIndicator() {
            const el = document.getElementById('statusCenter');
            if (!el) return;
            if (!selectedPath || !modelsByPath[selectedPath]) {
                el.textContent = '';
                return;
            }
            const m = modelsByPath[selectedPath];
            const cur = m.modified.getValue();
            const head = m.original;
            if (!isFileDirty(selectedPath) && cur === head) {
                el.textContent = 'Clean (matches branch)';
                el.style.color = '#bbf7d0';
                return;
            }
            const staged = stagedFiles[selectedPath];
            if (staged !== undefined && staged !== cur) {
                el.textContent = 'Staged snapshot outdated — edit & re-stage';
                el.style.color = '#fecaca';
                return;
            }
            if (staged !== undefined && staged === cur) {
                el.textContent = 'Staged — ready to commit';
                el.style.color = '#a5f3fc';
                return;
            }
            if (isFileDirty(selectedPath)) {
                el.textContent = 'Unsaved — Save or Ctrl+S';
                el.style.color = '#fecaca';
                return;
            }
            if (workingTree[selectedPath] !== undefined && cur !== head) {
                el.textContent = 'Saved locally — not staged yet';
                el.style.color = '#fde68a';
                return;
            }
            el.textContent = '';
        }

        function tabMarkersForPath(path) {
            const m = modelsByPath[path];
            if (!m) return { lead: '', trail: '' };
            const cur = m.modified.getValue();
            const lead = isFileDirty(path) ? '<span class="ide-tab-dot" title="Unsaved"></span>' : '';
            const staged = stagedFiles[path];
            let trail = '';
            if (staged !== undefined && staged !== cur) {
                trail = '<span class="ide-tab-staged" title="Staged (outdated)">S*</span>';
            } else if (staged !== undefined && staged === cur) {
                trail = '<span class="ide-tab-staged" title="Staged">S</span>';
            }
            return { lead, trail };
        }

        function setStatus(msg, isError = false) {
            document.getElementById('statusLeft').textContent = msg;
            document.getElementById('statusLeft').style.color = isError ? '#fecaca' : '#eff6ff';
        }

        function nowTime() {
            return new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' });
        }

        function setActionBadge(action, state, label) {
            const el = document.getElementById(`action${action}`);
            if (!el) return;
            el.classList.remove('pending', 'ok', 'error');
            if (state) el.classList.add(state);
            const mark = state === 'ok' ? '✓' : state === 'error' ? '✕' : state === 'pending' ? '…' : '•';
            el.innerHTML = `<span class="mark">${mark}</span>${label} <small>@ ${nowTime()}</small>`;
        }

        function getLanguage(path) {
            const map = {
                '.blade.php': 'php', '.php': 'php', '.js': 'javascript', '.ts': 'typescript',
                '.json': 'json', '.md': 'markdown', '.yml': 'yaml', '.yaml': 'yaml',
                '.css': 'css', '.html': 'html', '.sh': 'shell'
            };
            const ext = Object.keys(map).find((k) => path.endsWith(k));
            return ext ? map[ext] : 'plaintext';
        }

        function countWorkingChanges() {
            const paths = new Set();
            Object.keys(modelsByPath).forEach((path) => {
                if (isFileDirty(path)) paths.add(path);
            });
            Object.keys(workingTree).forEach((path) => {
                const m = modelsByPath[path];
                if (m && workingTree[path] !== undefined && workingTree[path] !== m.original) {
                    paths.add(path);
                }
            });
            Object.keys(stagedFiles).forEach((p) => paths.add(p));
            Object.keys(workingTree).forEach((path) => {
                if (!modelsByPath[path]) paths.add(path);
            });
            return paths.size;
        }

        function updateCursorStatus() {
            const pos = editor && editor.getPosition ? editor.getPosition() : null;
            const stagedCount = Object.keys(stagedFiles).length;
            const workingCount = countWorkingChanges();
            const location = pos ? `Ln ${pos.lineNumber}, Col ${pos.column}` : 'Ln -, Col -';
            document.getElementById('statusRight').textContent = `${location} | Working: ${workingCount} | Staged: ${stagedCount}`;
        }

        function refreshActionState() {
            const stagedCount = Object.keys(stagedFiles).length;
            const workingCount = countWorkingChanges();
            const pill = document.getElementById('stagedPill');
            const stageBtn = document.getElementById('stageBtn');
            pill.textContent = `Staged: ${stagedCount}`;
            pill.classList.toggle('active', stagedCount > 0 || workingCount > 0);
            if (stageBtn) {
                stageBtn.textContent = localGitMirrorConfigured ? 'Stage (Git)' : 'Stage (Browser)';
                stageBtn.title = localGitMirrorConfigured
                    ? `Stages in browser + git add in: ${localGitMirrorPath || '(configured)'}`
                    : 'Stages in browser only. Configure path for real git add.';
            }

            const commitBtn = document.getElementById('commitBtn');
            const pushBtn = document.getElementById('pushBtn');
            commitBtn.disabled = stagedCount === 0;
            pushBtn.disabled = stagedCount > 0;
            commitBtn.style.opacity = stagedCount === 0 ? '0.65' : '1';
            pushBtn.style.opacity = stagedCount > 0 ? '0.65' : '1';
        }

        function buildTree(paths) {
            const root = {};
            paths.forEach((item) => {
                const chunks = item.path.split('/');
                let node = root;
                chunks.forEach((chunk, index) => {
                    node[chunk] = node[chunk] || { __type: index === chunks.length - 1 ? 'file' : 'folder', __children: {} };
                    if (node[chunk].__type === 'folder') {
                        node = node[chunk].__children;
                    }
                });
            });
            return root;
        }

        function sortTreeEntries(treeNode) {
            return Object.keys(treeNode).sort((a, b) => {
                const aType = treeNode[a]?.__type === 'folder' ? 0 : 1;
                const bType = treeNode[b]?.__type === 'folder' ? 0 : 1;
                if (aType !== bType) return aType - bType;
                return a.localeCompare(b);
            });
        }

        function renderTreeNode(parent, name, node, depth, fullPath) {
            const row = document.createElement('div');
            row.className = `tree-row ${selectedPath === fullPath ? 'active' : ''}`;
            row.style.paddingLeft = `${10 + depth * 14}px`;
            row.setAttribute('title', fullPath);

            const caret = document.createElement('span');
            caret.className = 'tree-caret';
            const icon = document.createElement('span');
            icon.className = 'tree-icon';
            const label = document.createElement('span');
            label.className = 'tree-name';
            label.textContent = name;
            label.setAttribute('title', fullPath);

            if (node.__type === 'folder') {
                const isCollapsed = collapsedFolders.has(fullPath);
                caret.textContent = '▸';
                caret.classList.toggle('expanded', !isCollapsed);
                icon.textContent = isCollapsed ? '📁' : '📂';
                icon.classList.add('folder');
                row.appendChild(caret);
                row.appendChild(icon);
                row.appendChild(label);
                row.addEventListener('click', () => {
                    if (collapsedFolders.has(fullPath)) collapsedFolders.delete(fullPath);
                    else collapsedFolders.add(fullPath);
                    renderTree();
                });
                parent.appendChild(row);

                if (!isCollapsed) {
                    sortTreeEntries(node.__children).forEach((child) => {
                        renderTreeNode(parent, child, node.__children[child], depth + 1, `${fullPath}/${child}`);
                    });
                }
                return;
            }

            caret.textContent = '';
            icon.textContent = '📄';
            icon.classList.add('file');
            row.appendChild(caret);
            row.appendChild(icon);
            row.appendChild(label);
            row.addEventListener('click', async () => {
                await openFile(fullPath);
            });
            parent.appendChild(row);
        }

        function getChangedPathsArray() {
            const changedPaths = new Set();
            Object.keys(modelsByPath).forEach((path) => {
                if (isFileDirty(path)) changedPaths.add(path);
            });
            Object.keys(workingTree).forEach((path) => {
                const m = modelsByPath[path];
                if (m && workingTree[path] !== undefined && workingTree[path] !== m.original) {
                    changedPaths.add(path);
                }
            });
            Object.keys(stagedFiles).forEach((p) => changedPaths.add(p));
            Object.keys(workingTree).forEach((path) => {
                if (!modelsByPath[path]) changedPaths.add(path);
            });
            return [...changedPaths].sort((a, b) => a.localeCompare(b));
        }

        function currentContentForPath(path) {
            const model = modelsByPath[path];
            if (model) return model.modified.getValue();
            if (workingTree[path] !== undefined) return workingTree[path];
            if (stagedFiles[path] !== undefined) return stagedFiles[path];
            return undefined;
        }

        function fileHasUnstagedChange(path) {
            const model = modelsByPath[path];
            if (stagedFiles[path] !== undefined) {
                const current = currentContentForPath(path);
                return current !== undefined && current !== stagedFiles[path];
            }
            if (model) return model.modified.getValue() !== model.original;
            if (workingTree[path] !== undefined) return true;
            return false;
        }

        function getDiffBuckets() {
            const stagedPaths = Object.keys(stagedFiles).sort((a, b) => a.localeCompare(b));
            const unstaged = new Set();
            getChangedPathsArray().forEach((path) => {
                if (fileHasUnstagedChange(path)) unstaged.add(path);
            });
            stagedPaths.forEach((path) => {
                if (fileHasUnstagedChange(path)) unstaged.add(path);
            });
            return {
                stagedPaths,
                unstagedPaths: [...unstaged].sort((a, b) => a.localeCompare(b)),
            };
        }

        function stageFileByPath(path) {
            const content = currentContentForPath(path);
            if (content === undefined) {
                setActionBadge('Stage', 'error', 'Stage failed');
                setStatus(`Open or save ${path} before staging.`, true);
                return false;
            }
            stagedFiles[path] = content;
            persistWorkspace();
            renderTabs();
            renderTree();
            updateCursorStatus();
            refreshActionState();
            updateFileStateIndicator();
            if (selectedPath && modelsByPath[selectedPath]) setMonacoModels(selectedPath, activeDiffContext);
            return true;
        }

        function unstageFileByPath(path) {
            if (stagedFiles[path] === undefined) return false;
            delete stagedFiles[path];
            persistWorkspace();
            renderTabs();
            renderTree();
            updateCursorStatus();
            refreshActionState();
            updateFileStateIndicator();
            if (selectedPath && modelsByPath[selectedPath]) setMonacoModels(selectedPath, activeDiffContext);
            return true;
        }

        function renderDiffSectionHeader(container, titleText, buttonText, buttonClass, onClick) {
            const row = document.createElement('div');
            row.className = 'diff-section-title-row';
            const title = document.createElement('div');
            title.className = 'diff-section-title';
            title.textContent = titleText;
            const action = document.createElement('button');
            action.type = 'button';
            action.className = `diff-section-action ${buttonClass || ''}`.trim();
            action.textContent = buttonText;
            action.title = buttonClass === 'stage-all' ? 'Stage all files' : 'Unstage all files';
            action.setAttribute('aria-label', action.title);
            action.addEventListener('click', async (event) => {
                event.stopPropagation();
                await onClick();
            });
            row.appendChild(title);
            row.appendChild(action);
            container.appendChild(row);
        }

        function renderFlatChangedFiles(container, paths, section) {
            paths.forEach((fullPath) => {
                const row = document.createElement('div');
                row.className = `tree-row tree-row-file-flat ${selectedPath === fullPath ? 'active' : ''}`;
                row.setAttribute('title', fullPath);
                const icon = document.createElement('span');
                icon.className = 'tree-icon file';
                icon.textContent = '📄';
                icon.setAttribute('title', fullPath);
                const label = document.createElement('span');
                label.className = 'tree-name';
                label.textContent = fullPath.split('/').pop() || fullPath;
                label.setAttribute('title', fullPath);
                row.appendChild(icon);
                row.appendChild(label);

                const actions = document.createElement('div');
                actions.className = 'tree-row-actions';
                const isStaged = stagedFiles[fullPath] !== undefined;
                const inStagedSection = section === 'staged';

                const actionBtn = document.createElement('button');
                actionBtn.type = 'button';
                actionBtn.className = 'file-inline-action';
                actionBtn.textContent = inStagedSection ? '−' : '+';
                actionBtn.title = inStagedSection ? 'Unstage file' : 'Stage file';
                actionBtn.setAttribute('aria-label', inStagedSection ? 'Unstage file' : 'Stage file');
                actionBtn.addEventListener('click', async (event) => {
                    event.stopPropagation();
                    if (inStagedSection) {
                        const ok = unstageFileByPath(fullPath);
                        if (ok) {
                            setActionBadge('Stage', 'ok', 'Unstaged file');
                            setStatus(`Unstaged ${fullPath}.`);
                        }
                        return;
                    }
                    const ok = stageFileByPath(fullPath);
                    if (!ok) return;
                    setActionBadge('Stage', 'pending', 'Staging');
                    const mirror = await mirrorStagedToLocalGit();
                    if (mirror.ok) {
                        setActionBadge('Stage', 'ok', 'Staged + mirrored');
                        setStatus(`Staged ${fullPath}. Mirrored to server clone (git add).`);
                    } else if (mirror.error) {
                        setActionBadge('Stage', 'error', 'Mirror failed');
                        setStatus(`Staged ${fullPath}. Local mirror: ${mirror.error}`, true);
                    } else {
                        setActionBadge('Stage', 'ok', localGitMirrorConfigured ? 'Staged' : 'Staged browser');
                        setStatus(localGitMirrorConfigured
                            ? `Staged ${fullPath}.`
                            : `Staged ${fullPath}. Browser only (no local git mirror path).`);
                    }
                });
                actions.appendChild(actionBtn);
                row.appendChild(actions);
                row.addEventListener('click', async () => {
                    await openFile(fullPath, false, section === 'staged' ? 'staged' : 'unstaged');
                });
                container.appendChild(row);
            });
        }

        function renderTree() {
            const query = document.getElementById('searchInput').value.trim().toLowerCase();
            const changedList = getChangedPathsArray();

            const container = document.getElementById('treeContainer');
            container.innerHTML = '';

            if (showChangedOnly) {
                const buckets = getDiffBuckets();
                let stagedPaths = buckets.stagedPaths;
                let unstagedPaths = buckets.unstagedPaths;
                if (query) {
                    stagedPaths = stagedPaths.filter((p) => p.toLowerCase().includes(query));
                    unstagedPaths = unstagedPaths.filter((p) => p.toLowerCase().includes(query));
                }
                if (!stagedPaths.length && !unstagedPaths.length) {
                    container.innerHTML = '<div class="ide-hint" style="padding:10px;">No staged/unstaged files.</div>';
                    return;
                }
                if (stagedPaths.length) {
                    renderDiffSectionHeader(
                        container,
                        `Staged (${stagedPaths.length})`,
                        '−',
                        'unstage-all',
                        async () => {
                            let changed = 0;
                            stagedPaths.forEach((path) => {
                                if (unstageFileByPath(path)) changed++;
                            });
                            if (changed > 0) {
                                setActionBadge('Stage', 'ok', 'Unstaged all');
                                setStatus(`Unstaged ${changed} file(s).`);
                            }
                        }
                    );
                    renderFlatChangedFiles(container, stagedPaths, 'staged');
                }
                if (unstagedPaths.length) {
                    renderDiffSectionHeader(
                        container,
                        `Unstaged (${unstagedPaths.length})`,
                        '+',
                        'stage-all',
                        async () => {
                            let stagedCount = 0;
                            unstagedPaths.forEach((path) => {
                                if (stageFileByPath(path)) stagedCount++;
                            });
                            if (stagedCount === 0) return;
                            setActionBadge('Stage', 'pending', 'Staging all');
                            const mirror = await mirrorStagedToLocalGit();
                            if (mirror.ok) {
                                setActionBadge('Stage', 'ok', 'Staged all + mirrored');
                                setStatus(`Staged ${stagedCount} file(s). Mirrored to server clone (git add).`);
                            } else if (mirror.error) {
                                setActionBadge('Stage', 'error', 'Mirror failed');
                                setStatus(`Staged ${stagedCount} file(s). Local mirror: ${mirror.error}`, true);
                            } else {
                                setActionBadge('Stage', 'ok', localGitMirrorConfigured ? 'Staged all' : 'Staged all browser');
                                setStatus(localGitMirrorConfigured
                                    ? `Staged ${stagedCount} file(s).`
                                    : `Staged ${stagedCount} file(s). Browser only (no local git mirror path).`);
                            }
                        }
                    );
                    renderFlatChangedFiles(container, unstagedPaths, 'unstaged');
                }
                return;
            }

            let scoped = allFiles;
            const filtered = query ? scoped.filter((f) => f.path.toLowerCase().includes(query)) : scoped;
            if (!filtered.length) {
                container.innerHTML = '<div class="ide-hint" style="padding:10px;">No files found.</div>';
                return;
            }
            const tree = buildTree(filtered);
            sortTreeEntries(tree).forEach((name) => {
                renderTreeNode(container, name, tree[name], 0, name);
            });
        }

        function getAllFolderPaths(paths) {
            const folders = new Set();
            paths.forEach((item) => {
                const parts = item.path.split('/');
                let curr = '';
                for (let i = 0; i < parts.length - 1; i++) {
                    curr = curr ? `${curr}/${parts[i]}` : parts[i];
                    folders.add(curr);
                }
            });
            return folders;
        }

        function renderTabs() {
            const tabsBar = document.getElementById('tabsBar');
            if (!openTabs.length) {
                tabsBar.innerHTML = '<div class="ide-tab active" data-path="">No file open</div>';
                return;
            }
            tabsBar.innerHTML = openTabs.map((path) => {
                const name = path.split('/').pop();
                const { lead, trail } = tabMarkersForPath(path);
                const escTitle = path.replace(/&/g, '&amp;').replace(/"/g, '&quot;');
                return `<div class="ide-tab ${selectedPath === path ? 'active' : ''}" data-path="${path.replace(/"/g, '&quot;')}" title="${escTitle}">
                    ${lead}<span>${name}</span>${trail}
                </div>`;
            }).join('');

            tabsBar.querySelectorAll('.ide-tab').forEach((el) => {
                el.addEventListener('click', async () => {
                    const path = el.getAttribute('data-path');
                    if (path) await openFile(path, true);
                });
            });
        }

        function setDiffMode(enabled) {
            showDiff = enabled;
            showChangedOnly = enabled;
            if (!enabled) activeDiffContext = 'working';
            document.getElementById('editPane').classList.toggle('hidden', enabled);
            document.getElementById('diffPane').classList.toggle('hidden', !enabled);
            document.getElementById('toggleDiffBtn').textContent = enabled ? 'Editor' : 'Diff';
            document.getElementById('activityDiff').classList.toggle('active', enabled);
            document.getElementById('activityExplorer').classList.toggle('active', !enabled);
            const treeActions = document.getElementById('treeActions');
            if (treeActions) treeActions.style.display = enabled ? 'none' : '';
            const sidebarTitle = document.getElementById('sidebarTitle');
            if (sidebarTitle) sidebarTitle.textContent = enabled ? 'Changed files' : 'Explorer';
            renderTree();
            editor.layout();
            diffEditor.layout();
        }

        function setSidebarMode(mode) {
            const title = document.getElementById('sidebarTitle');
            const tree = document.getElementById('treeContainer');
            const aiPanel = document.getElementById('aiPanel');
            const searchBox = document.querySelector('.ide-sidebar-search');
            const treeActions = document.getElementById('treeActions');
            document.getElementById('activityExplorer').classList.toggle('active', mode === 'explorer');
            document.getElementById('activityAi').classList.toggle('active', mode === 'ai');
            if (mode === 'ai') {
                title.textContent = 'AI Assistant';
                tree.classList.add('hidden');
                searchBox.classList.add('hidden');
                treeActions.classList.add('hidden');
                aiPanel.classList.remove('hidden');
            } else {
                title.textContent = showChangedOnly ? 'Changed files' : 'Explorer';
                tree.classList.remove('hidden');
                searchBox.classList.remove('hidden');
                if (treeActions) treeActions.style.display = showChangedOnly ? 'none' : '';
                treeActions.classList.remove('hidden');
                aiPanel.classList.add('hidden');
            }
        }

        async function toggleFullscreen() {
            const btn = document.getElementById('fullscreenBtn');
            if (!document.fullscreenElement) {
                if (ideWrapper.requestFullscreen) {
                    await ideWrapper.requestFullscreen();
                }
                ideWrapper.classList.add('fullscreen');
                btn.textContent = 'Exit Fullscreen';
            } else {
                if (document.exitFullscreen) {
                    await document.exitFullscreen();
                }
                ideWrapper.classList.remove('fullscreen');
                btn.textContent = 'Fullscreen';
            }
            editor.layout();
            diffEditor.layout();
        }

        async function loadTree() {
            const branch = document.getElementById('branchInput').value.trim();
            if (!branch) {
                setActionBadge('Load', 'error', 'Reload failed');
                return setStatus('Branch is required.', true);
            }
            setActionBadge('Load', 'pending', 'Reloading');
            setStatus('Loading repository files...');
            const res = await fetch(`${routes.tree}?branch=${encodeURIComponent(branch)}`);
            const json = await res.json();
            if (!res.ok) {
                setActionBadge('Load', 'error', 'Reload failed');
                return setStatus(json.message || 'Failed to load files.', true);
            }
            allFiles = json.data || [];
            collapsedFolders = getAllFolderPaths(allFiles);
            restoreWorkspace();
            renderTree();
            renderTabs();
            updateCursorStatus();
            refreshActionState();
            setActionBadge('Load', 'ok', `Reloaded ${allFiles.length}`);
            setStatus(`Loaded ${allFiles.length} files from ${branch}.`);
        }

        function setMonacoModels(path, diffContext = 'working') {
            const data = modelsByPath[path];
            if (!data) return;
            editor.setModel(data.modified);
            if (lastDiffOriginalModel) {
                lastDiffOriginalModel.dispose();
                lastDiffOriginalModel = null;
            }
            if (lastDiffModifiedModel) {
                lastDiffModifiedModel.dispose();
                lastDiffModifiedModel = null;
            }

            let originalContent = data.original;
            let modifiedModel = data.modified;

            if (diffContext === 'staged' && stagedFiles[path] !== undefined) {
                originalContent = data.original;
                lastDiffModifiedModel = monaco.editor.createModel(stagedFiles[path], data.language);
                modifiedModel = lastDiffModifiedModel;
            } else if (diffContext === 'unstaged' && stagedFiles[path] !== undefined) {
                originalContent = stagedFiles[path];
                modifiedModel = data.modified;
            }

            lastDiffOriginalModel = monaco.editor.createModel(originalContent, data.language);
            diffEditor.setModel({ original: lastDiffOriginalModel, modified: modifiedModel });
            updateCursorStatus();
            renderTabs();
            renderTree();
            updateFileStateIndicator();
        }

        async function openFile(path, skipFetchIfOpen = false, diffContext = 'working') {
            const alreadyOpen = !!modelsByPath[path];
            if (alreadyOpen && skipFetchIfOpen) {
                selectedPath = path;
                activeDiffContext = diffContext;
                setMonacoModels(path, activeDiffContext);
                setStatus(`Opened ${path}.`);
                return;
            }

            if (!alreadyOpen) {
                const branch = document.getElementById('branchInput').value.trim();
                setStatus(`Loading ${path}...`);
                const res = await fetch(`${routes.file}?branch=${encodeURIComponent(branch)}&path=${encodeURIComponent(path)}`);
                const json = await res.json();
                if (!res.ok) return setStatus(json.message || 'Failed to load file.', true);
                const headContent = json?.data?.content || '';
                const language = getLanguage(path);
                const modified = monaco.editor.createModel(headContent, language);
                const draft = workingTree[path];
                if (draft !== undefined && draft !== headContent) {
                    modified.setValue(draft);
                }
                modelsByPath[path] = { original: headContent, modified, language };
                modified.onDidChangeContent(() => {
                    renderTabs();
                    renderTree();
                    updateCursorStatus();
                    refreshActionState();
                    updateFileStateIndicator();
                });
                if (!openTabs.includes(path)) openTabs.push(path);
            }

            selectedPath = path;
            activeDiffContext = diffContext;
            setMonacoModels(path, activeDiffContext);
            setStatus(`Opened ${path}.`);
        }

        async function mirrorStagedToLocalGit() {
            if (!localGitMirrorConfigured) {
                return { skipped: true };
            }
            const entries = Object.entries(stagedFiles).map(([path, content]) => ({ path, content }));
            if (!entries.length) return { skipped: true };
            try {
                const res = await fetch(routes.gitStage, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({ files: entries }),
                });
                const json = await res.json().catch(() => ({}));
                if (res.ok && json.data && json.data.local_git === false) {
                    return { skipped: true };
                }
                if (!res.ok) {
                    return { error: json.message || 'Local git mirror failed.' };
                }
                if (json.data && json.data.local_git === true) {
                    return { ok: true };
                }
                return { skipped: true };
            } catch (e) {
                return { error: e.message || 'Network error' };
            }
        }

        async function stageCurrentFile() {
            if (!selectedPath || !modelsByPath[selectedPath]) {
                setActionBadge('Stage', 'error', 'Stage failed');
                setStatus('Open a file first.', true);
                return;
            }
            const model = modelsByPath[selectedPath];
            const content = model.modified.getValue();
            if (content === model.original) {
                setActionBadge('Stage', 'error', 'Nothing to stage');
                setStatus(`No changes to stage for ${selectedPath}.`, true);
                return;
            }
            setActionBadge('Stage', 'pending', 'Staging');
            stagedFiles[selectedPath] = content;
            persistWorkspace();
            renderTabs();
            updateCursorStatus();
            refreshActionState();
            updateFileStateIndicator();
            setStatus(`Staged ${selectedPath}. Syncing…`);
            const mirror = await mirrorStagedToLocalGit();
            if (mirror.ok) {
                setActionBadge('Stage', 'ok', 'Staged + mirrored');
                setStatus(`Staged ${selectedPath}. Mirrored to server clone (git add).`);
            } else if (mirror.error) {
                setActionBadge('Stage', 'error', 'Mirror failed');
                setStatus(`Staged ${selectedPath}. Local mirror: ${mirror.error}`, true);
            } else {
                setActionBadge('Stage', 'ok', localGitMirrorConfigured ? 'Staged' : 'Staged browser');
                setStatus(localGitMirrorConfigured
                    ? `Staged ${selectedPath}.`
                    : `Staged ${selectedPath}. Browser only (no local git mirror path).`);
            }
        }

        async function commitStagedFiles() {
            const message = document.getElementById('commitMessage').value.trim();
            if (!message) {
                setActionBadge('Commit', 'error', 'Commit failed');
                return setStatus('Commit message is required.', true);
            }
            const entries = Object.entries(stagedFiles).map(([path, content]) => ({ path, content }));
            if (!entries.length) {
                setActionBadge('Commit', 'error', 'No staged files');
                return setStatus('No staged files to commit.', true);
            }

            setActionBadge('Commit', 'pending', `Committing ${entries.length}`);
            setStatus(`Committing ${entries.length} staged file(s)...`);
            const res = await fetch(routes.commit, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ message, files: entries }),
            });
            const json = await res.json();
            if (!res.ok) {
                setActionBadge('Commit', 'error', 'Commit failed');
                return setStatus(json.message || 'Commit failed.', true);
            }

            entries.forEach((entry) => {
                if (modelsByPath[entry.path]) {
                    modelsByPath[entry.path].original = entry.content;
                }
                delete workingTree[entry.path];
            });
            stagedFiles = {};
            persistWorkspace();
            renderTabs();
            updateCursorStatus();
            refreshActionState();
            if (selectedPath) setMonacoModels(selectedPath);
            updateFileStateIndicator();
            setActionBadge('Commit', 'ok', `Committed ${entries.length}`);
            setStatus(`Committed ${entries.length} file(s). Commit: ${json?.data?.commit_sha || '-'}`);
        }

        async function pushChanges() {
            setActionBadge('Push', 'pending', 'Checking push');
            setStatus('Checking push state...');
            const res = await fetch(routes.push, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
            });
            const json = await res.json();
            if (!res.ok) {
                setActionBadge('Push', 'error', 'Push check failed');
                return setStatus(json.message || 'Push check failed.', true);
            }
            setActionBadge('Push', 'ok', 'Push up to date');
            setStatus(json.message || 'Branch is up to date.');
        }

        require.config({ paths: { vs: 'https://cdnjs.cloudflare.com/ajax/libs/monaco-editor/0.52.2/min/vs' } });
        require(['vs/editor/editor.main'], function () {
            editor = monaco.editor.create(document.getElementById('editPane'), {
                theme: 'vs',
                language: 'plaintext',
                automaticLayout: true,
                minimap: { enabled: true },
                fontSize: 14,
                roundedSelection: false,
                scrollBeyondLastLine: false,
            });

            diffEditor = monaco.editor.createDiffEditor(document.getElementById('diffPane'), {
                theme: 'vs',
                automaticLayout: true,
            });

            editor.onDidChangeCursorPosition(updateCursorStatus);
            editor.onDidChangeModel(() => updateFileStateIndicator());

            document.getElementById('loadBtn').addEventListener('click', loadTree);
            document.getElementById('saveLocalBtn').addEventListener('click', saveCurrentFileLocal);
            document.getElementById('commitBtn').addEventListener('click', commitStagedFiles);
            document.getElementById('pushBtn').addEventListener('click', pushChanges);
            document.getElementById('toggleDiffBtn').addEventListener('click', () => setDiffMode(!showDiff));
            document.getElementById('fullscreenBtn').addEventListener('click', toggleFullscreen);
            document.getElementById('searchInput').addEventListener('input', renderTree);
            document.getElementById('collapseAllBtn').addEventListener('click', () => {
                collapsedFolders = getAllFolderPaths(allFiles);
                renderTree();
            });
            document.getElementById('expandAllBtn').addEventListener('click', () => {
                collapsedFolders = new Set();
                renderTree();
            });
            document.getElementById('activityExplorer').addEventListener('click', () => {
                setSidebarMode('explorer');
                setDiffMode(false);
            });
            document.getElementById('activityDiff').addEventListener('click', () => setDiffMode(!showDiff));
            document.getElementById('activityAi').addEventListener('click', () => setSidebarMode('ai'));
            document.getElementById('aiAssistBtn').addEventListener('click', () => setSidebarMode('ai'));

            window.addEventListener('keydown', (e) => {
                if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
                    e.preventDefault();
                    saveCurrentFileLocal();
                }
                if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'b') {
                    e.preventDefault();
                    const panel = document.getElementById('sidebarPanel');
                    panel.classList.toggle('hidden');
                }
                if (e.key === 'F11') {
                    e.preventDefault();
                    toggleFullscreen();
                }
            });

            document.addEventListener('fullscreenchange', () => {
                const isFs = !!document.fullscreenElement;
                ideWrapper.classList.toggle('fullscreen', isFs);
                document.getElementById('fullscreenBtn').textContent = isFs ? 'Exit Fullscreen' : 'Fullscreen';
                editor.layout();
                diffEditor.layout();
            });

            setSidebarMode('explorer');
            setDiffMode(false);
            refreshActionState();
            loadTree();
        });
    </script>
@endsection
