@extends('admin_panel.layout.app')

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card shadow-sm">
                    <div class="card-header d-flex flex-wrap align-items-center justify-content-between">
                        <div>
                            <h3 class="card-title mb-0">
                                <i class="fas fa-cloud-download-alt text-primary mr-2"></i> Software Update
                            </h3>
                        </div>
                        <div class="d-flex align-items-center" style="gap: 8px;">
                            <span class="badge badge-info px-3 py-2 font-weight-bold" style="font-size: 0.85rem;">
                                Current Version: v<span id="currentVersionText">{{ $currentVersion }}</span>
                            </span>
                            <a href="{{ route('settings.index') }}" class="btn btn-sm btn-outline-secondary">
                                <i class="fas fa-arrow-left mr-1"></i> Back to Settings
                            </a>
                        </div>
                    </div>

                    <div class="card-body">
                        <!-- POS Warning -->
                        <div class="alert alert-warning d-flex align-items-center mb-4" role="alert">
                            <i class="fas fa-exclamation-triangle fa-lg mr-3"></i>
                            <div>
                                <strong>Do not use POS during update.</strong>
                                Installing an update will temporarily stop Apache and MySQL, back up your database and code, apply new files, run database migrations, and restart services automatically.
                            </div>
                        </div>

                        <!-- Feed URL & Backup Info -->
                        <div class="row mb-4">
                            <div class="col-lg-8 mb-3 mb-lg-0">
                                <div class="p-3 rounded border bg-light h-100">
                                    <label for="feedUrlInput" class="font-weight-bold mb-2 d-block">
                                        <i class="fas fa-link mr-1 text-secondary"></i> Update Feed URL
                                    </label>
                                    <div class="input-group">
                                        <input type="url" id="feedUrlInput" class="form-control"
                                            value="{{ $feedUrl }}"
                                            placeholder="https://yourdomain.com/updates/desktop/latest.json"
                                            {{ $canEdit ? '' : 'readonly' }}>
                                        @if($canEdit)
                                            <div class="input-group-append">
                                                <button type="button" id="saveFeedUrlBtn" class="btn btn-outline-secondary">
                                                    <i class="fas fa-save mr-1"></i> Save URL
                                                </button>
                                            </div>
                                        @endif
                                    </div>
                                    <small class="text-muted d-block mt-2">
                                        Points to the <code>latest.json</code> update manifest on your server.
                                    </small>
                                    <div id="feedUrlMessage" class="mt-2 small" style="display: none;"></div>
                                </div>
                            </div>
                            <div class="col-lg-4">
                                <div class="p-3 rounded border bg-light h-100">
                                    <div class="font-weight-bold mb-2">
                                        <i class="fas fa-shield-alt mr-1 text-success"></i> Safety &amp; Backups
                                    </div>
                                    <p class="small text-muted mb-1">
                                        Before any files are replaced, a full database dump and code backup are saved to:
                                    </p>
                                    <code class="small d-block text-break">{{ $backupDir }}</code>
                                    <p class="small text-muted mt-2 mb-0">
                                        Business data, <code>.env</code>, <code>public/uploads</code>, and <code>license.lic</code> are always preserved.
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Check for Updates Action -->
                        <div class="d-flex flex-wrap align-items-center mb-4" style="gap: 10px;">
                            <button type="button" id="checkUpdatesBtn" class="btn btn-primary">
                                <i class="fas fa-sync-alt mr-1"></i> Check for Updates
                            </button>
                            <span id="checkSpinner" class="text-muted small" style="display: none;">
                                <i class="fas fa-spinner fa-spin mr-1"></i> Checking update server...
                            </span>
                        </div>

                        <!-- Check Result / Error -->
                        <div id="checkAlert" class="alert" style="display: none;" role="alert"></div>

                        <!-- Available Update Details -->
                        <div id="updateDetailsCard" class="card border-primary mb-4" style="display: none;">
                            <div class="card-header bg-primary text-white d-flex flex-wrap justify-content-between align-items-center">
                                <span class="font-weight-bold">
                                    <i class="fas fa-gift mr-1"></i> New Version Available: v<span id="latestVersionText"></span>
                                </span>
                                <span id="releaseMetaText" class="small"></span>
                            </div>
                            <div class="card-body">
                                <h6 class="font-weight-bold text-uppercase text-muted small mb-2">Release Notes / Changelog</h6>
                                <pre id="releaseNotesText" class="p-3 bg-light border rounded small mb-3" style="white-space: pre-wrap; max-height: 260px; overflow-y: auto;"></pre>

                                <div id="fullInstallerAlert" class="alert alert-danger" style="display: none;">
                                    <i class="fas fa-exclamation-circle mr-1"></i>
                                    <strong>Full Installer Required:</strong> This release cannot be installed via the in-app updater. Please download and run the full desktop installer instead.
                                </div>

                                @if($canEdit)
                                    <button type="button" id="installUpdateBtn" class="btn btn-success font-weight-bold">
                                        <i class="fas fa-download mr-1"></i> Install Update
                                    </button>
                                @else
                                    <div class="text-muted small">
                                        <i class="fas fa-lock mr-1"></i> You need settings edit permission to install updates.
                                    </div>
                                @endif
                            </div>
                        </div>

                        <!-- Progress & Status Area -->
                        <div id="progressCard" class="card border-info" style="{{ $isRunning || (!empty($status['phase']) && $status['phase'] !== 'idle') ? '' : 'display: none;' }}">
                            <div class="card-header bg-light d-flex justify-content-between align-items-center">
                                <span class="font-weight-bold">
                                    <i class="fas fa-tasks mr-1 text-info"></i> Update Progress
                                </span>
                                <span id="statusPhaseBadge" class="badge badge-info text-uppercase">{{ $status['phase'] ?? 'idle' }}</span>
                            </div>
                            <div class="card-body">
                                <div class="progress mb-3" style="height: 24px;">
                                    <div id="updateProgressBar"
                                        class="progress-bar progress-bar-striped progress-bar-animated bg-info font-weight-bold"
                                        role="progressbar"
                                        style="width: {{ (int) ($status['percent'] ?? 0) }}%;"
                                        aria-valuenow="{{ (int) ($status['percent'] ?? 0) }}"
                                        aria-valuemin="0"
                                        aria-valuemax="100">
                                        {{ (int) ($status['percent'] ?? 0) }}%
                                    </div>
                                </div>
                                <p id="statusMessageText" class="mb-2 font-weight-bold text-dark">{{ $status['message'] ?? '' }}</p>
                                <div id="statusRetryHint" class="small text-muted" style="display: none;">
                                    <i class="fas fa-circle-notch fa-spin mr-1"></i> Local web server is restarting, waiting for it to come back online...
                                </div>
                                <div id="statusErrorBox" class="alert alert-danger mt-3 mb-0" style="{{ !empty($status['error']) ? '' : 'display: none;' }}">
                                    <strong>Update Failed:</strong> <span id="statusErrorText">{{ $status['error'] ?? '' }}</span>
                                    <div id="statusRollbackText" class="mt-1 small">{{ $status['rollback'] ?? '' }}</div>
                                </div>
                                <div id="statusSuccessBox" class="alert alert-success mt-3 mb-0" style="{{ !empty($status['done']) && !empty($status['success']) ? '' : 'display: none;' }}">
                                    <i class="fas fa-check-circle mr-1"></i>
                                    Update completed successfully! Reloading page...
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('js')
<script>
(function () {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const routes = {
        saveFeedUrl: @json(route('software.update.feed-url')),
        check: @json(route('software.update.check')),
        install: @json(route('software.update.install')),
        status: @json(route('software.update.status')),
    };

    const feedUrlInput = document.getElementById('feedUrlInput');
    const saveFeedUrlBtn = document.getElementById('saveFeedUrlBtn');
    const feedUrlMessage = document.getElementById('feedUrlMessage');
    const checkUpdatesBtn = document.getElementById('checkUpdatesBtn');
    const checkSpinner = document.getElementById('checkSpinner');
    const checkAlert = document.getElementById('checkAlert');
    const updateDetailsCard = document.getElementById('updateDetailsCard');
    const latestVersionText = document.getElementById('latestVersionText');
    const releaseMetaText = document.getElementById('releaseMetaText');
    const releaseNotesText = document.getElementById('releaseNotesText');
    const fullInstallerAlert = document.getElementById('fullInstallerAlert');
    const installUpdateBtn = document.getElementById('installUpdateBtn');
    const progressCard = document.getElementById('progressCard');
    const statusPhaseBadge = document.getElementById('statusPhaseBadge');
    const updateProgressBar = document.getElementById('updateProgressBar');
    const statusMessageText = document.getElementById('statusMessageText');
    const statusRetryHint = document.getElementById('statusRetryHint');
    const statusErrorBox = document.getElementById('statusErrorBox');
    const statusErrorText = document.getElementById('statusErrorText');
    const statusRollbackText = document.getElementById('statusRollbackText');
    const statusSuccessBox = document.getElementById('statusSuccessBox');

    let pollTimer = null;
    let isUpdating = @json((bool) $isRunning);

    function formatBytes(bytes) {
        if (!bytes || bytes <= 0) return '';
        const mb = bytes / (1024 * 1024);
        return mb >= 1 ? mb.toFixed(1) + ' MB' : Math.round(bytes / 1024) + ' KB';
    }

    function showCheckAlert(type, message) {
        checkAlert.className = 'alert alert-' + type;
        checkAlert.textContent = message;
        checkAlert.style.display = 'block';
    }

    function setButtonsDisabled(disabled) {
        if (checkUpdatesBtn) checkUpdatesBtn.disabled = disabled;
        if (installUpdateBtn) installUpdateBtn.disabled = disabled;
        if (saveFeedUrlBtn) saveFeedUrlBtn.disabled = disabled;
    }

    async function postJson(url, payload) {
        const res = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify(payload || {}),
        });
        const data = await res.json().catch(() => ({}));
        return { ok: res.ok, status: res.status, data };
    }

    if (saveFeedUrlBtn) {
        saveFeedUrlBtn.addEventListener('click', async function () {
            feedUrlMessage.style.display = 'none';
            saveFeedUrlBtn.disabled = true;
            try {
                const { ok, data } = await postJson(routes.saveFeedUrl, {
                    feed_url: feedUrlInput.value.trim(),
                });
                feedUrlMessage.className = 'mt-2 small ' + (ok ? 'text-success' : 'text-danger');
                feedUrlMessage.textContent = data.message || (ok ? 'Saved.' : 'Could not save feed URL.');
                feedUrlMessage.style.display = 'block';
            } catch (err) {
                feedUrlMessage.className = 'mt-2 small text-danger';
                feedUrlMessage.textContent = 'Request failed: ' + err.message;
                feedUrlMessage.style.display = 'block';
            } finally {
                saveFeedUrlBtn.disabled = false;
            }
        });
    }

    checkUpdatesBtn.addEventListener('click', async function () {
        checkAlert.style.display = 'none';
        updateDetailsCard.style.display = 'none';
        checkSpinner.style.display = 'inline';
        checkUpdatesBtn.disabled = true;

        try {
            const { ok, data } = await postJson(routes.check, {
                feed_url: feedUrlInput ? feedUrlInput.value.trim() : '',
            });

            if (!ok || !data.ok) {
                showCheckAlert('danger', data.error || data.message || 'Failed to check for updates.');
                return;
            }

            if (data.already_running) {
                isUpdating = true;
                startPolling();
            }

            if (!data.update_available) {
                showCheckAlert('success', 'You are running the latest version (v' + data.current_version + ').');
                return;
            }

            latestVersionText.textContent = data.latest_version;
            const metaParts = [];
            if (data.size) metaParts.push(formatBytes(data.size));
            if (data.released_at) metaParts.push('Released: ' + data.released_at);
            releaseMetaText.textContent = metaParts.join(' | ');
            releaseNotesText.textContent = data.release_notes || data.changelog || 'No release notes provided.';

            const fullRequired = Boolean(data.full_installer_required);
            fullInstallerAlert.style.display = fullRequired ? 'block' : 'none';
            if (installUpdateBtn) {
                installUpdateBtn.disabled = fullRequired || isUpdating;
            }

            updateDetailsCard.style.display = 'block';
        } catch (err) {
            showCheckAlert('danger', 'Network error while checking for updates: ' + err.message);
        } finally {
            checkSpinner.style.display = 'none';
            if (!isUpdating) checkUpdatesBtn.disabled = false;
        }
    });

    if (installUpdateBtn) {
        installUpdateBtn.addEventListener('click', async function () {
            if (!confirm('Do not use POS during update. Start installing the update now?')) {
                return;
            }

            setButtonsDisabled(true);
            statusErrorBox.style.display = 'none';
            statusSuccessBox.style.display = 'none';
            statusRetryHint.style.display = 'none';
            progressCard.style.display = 'block';
            renderProgress({
                phase: 'starting',
                percent: 5,
                message: 'Initiating update...',
                done: false,
                success: false,
            });

            try {
                const { ok, data } = await postJson(routes.install, {});
                if (!ok || !data.ok) {
                    setButtonsDisabled(false);
                    statusErrorText.textContent = data.message || 'Could not start update.';
                    statusRollbackText.textContent = '';
                    statusErrorBox.style.display = 'block';
                    updateProgressBar.className = 'progress-bar bg-danger font-weight-bold';
                    return;
                }

                isUpdating = true;
                startPolling();
            } catch (err) {
                setButtonsDisabled(false);
                statusErrorText.textContent = 'Failed to start update: ' + err.message;
                statusRollbackText.textContent = '';
                statusErrorBox.style.display = 'block';
            }
        });
    }

    function renderProgress(st) {
        const pct = Math.max(0, Math.min(100, parseInt(st.percent || 0, 10)));
        progressCard.style.display = 'block';
        statusPhaseBadge.textContent = st.phase || 'working';
        updateProgressBar.style.width = pct + '%';
        updateProgressBar.setAttribute('aria-valuenow', String(pct));
        updateProgressBar.textContent = pct + '%';
        statusMessageText.textContent = st.message || '';

        if (st.done) {
            isUpdating = false;
            stopPolling();
            statusRetryHint.style.display = 'none';
            setButtonsDisabled(false);

            if (st.success) {
                statusPhaseBadge.className = 'badge badge-success text-uppercase';
                updateProgressBar.className = 'progress-bar bg-success font-weight-bold';
                statusSuccessBox.style.display = 'block';
                setTimeout(function () {
                    window.location.reload();
                }, 2000);
            } else {
                statusPhaseBadge.className = 'badge badge-danger text-uppercase';
                updateProgressBar.className = 'progress-bar bg-danger font-weight-bold';
                statusErrorText.textContent = st.error || 'Update failed.';
                statusRollbackText.textContent = st.rollback ? ('Rollback: ' + st.rollback) : '';
                statusErrorBox.style.display = 'block';
            }
        } else {
            statusPhaseBadge.className = 'badge badge-info text-uppercase';
            updateProgressBar.className = 'progress-bar progress-bar-striped progress-bar-animated bg-info font-weight-bold';
        }
    }

    async function pollStatus() {
        try {
            const res = await fetch(routes.status, {
                headers: { 'Accept': 'application/json' },
                cache: 'no-store',
            });
            if (!res.ok) {
                statusRetryHint.style.display = 'block';
                return;
            }
            const data = await res.json();
            statusRetryHint.style.display = 'none';
            renderProgress(data);
        } catch (err) {
            // Tolerate transient failures while Apache/MySQL restart
            statusRetryHint.style.display = 'block';
        }
    }

    function startPolling() {
        if (pollTimer) return;
        setButtonsDisabled(true);
        pollStatus();
        pollTimer = setInterval(pollStatus, 2000);
    }

    function stopPolling() {
        if (pollTimer) {
            clearInterval(pollTimer);
            pollTimer = null;
        }
    }

    if (isUpdating) {
        startPolling();
    }
})();
</script>
@endsection
