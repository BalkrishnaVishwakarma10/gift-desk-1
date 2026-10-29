{{-- Send To Client Modal --}}
<div id="send-to-client-modal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.65); z-index: 9999; backdrop-filter: blur(4px); align-items: center; justify-content: center; padding: 20px;">
    <div style="background: var(--color-surface); width: 100%; max-width: 540px; border-radius: 16px; border: 1.5px solid var(--color-border); box-shadow: 0 25px 50px -12px rgba(0,0,0,0.35); overflow: hidden; display: flex; flex-direction: column; animation: modalPop 0.2s cubic-bezier(0.16, 1, 0.3, 1);">
        
        {{-- Header --}}
        <div style="padding: 18px 24px; border-bottom: 1px solid var(--color-border); display: flex; justify-content: space-between; align-items: center; background: var(--color-surface-alt);">
            <div style="display: flex; align-items: center; gap: 10px;">
                <div style="width: 34px; height: 34px; border-radius: 8px; background: rgba(47, 109, 79, 0.12); color: var(--color-brand); display: flex; align-items: center; justify-content: center;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/>
                    </svg>
                </div>
                <div>
                    <h3 id="stc-modal-title" style="margin: 0; font-size: 1.05rem; font-weight: 700; color: var(--color-text);">Send Portal to Client</h3>
                    <p id="stc-project-name" style="margin: 0; font-size: 0.78rem; color: var(--color-muted);">Project Tracking Access</p>
                </div>
            </div>
            <button type="button" onclick="closeSendToClientModal()" style="background: none; border: none; font-size: 1.3rem; line-height: 1; color: var(--color-muted); cursor: pointer; padding: 4px 8px; border-radius: 6px;">
                &times;
            </button>
        </div>

        {{-- Body --}}
        <div style="padding: 22px 24px; display: flex; flex-direction: column; gap: 16px;">
            
            {{-- Loading State --}}
            <div id="stc-loading" style="display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 32px 0; gap: 12px;">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="var(--color-brand)" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="animation: spin 1s linear infinite;">
                    <line x1="12" y1="2" x2="12" y2="6"/><line x1="12" y1="18" x2="12" y2="22"/><line x1="4.93" y1="4.93" x2="7.76" y2="7.76"/><line x1="16.24" y1="16.24" x2="19.07" y2="19.07"/><line x1="2" y1="12" x2="6" y2="12"/><line x1="18" y1="12" x2="22" y2="12"/><line x1="4.93" y1="19.07" x2="7.76" y2="16.24"/><line x1="16.24" y1="7.76" x2="19.07" y2="4.93"/>
                </svg>
                <span style="font-size: 0.88rem; color: var(--color-muted);">Generating client credentials…</span>
            </div>

            {{-- Content Container --}}
            <div id="stc-content" style="display: none; flex-direction: column; gap: 14px;">
                
                {{-- Completed Warning Banner --}}
                <div id="stc-completed-warning" style="display: none; background: rgba(234, 88, 12, 0.12); border: 1px solid rgba(234, 88, 12, 0.3); border-radius: 8px; padding: 10px 14px; font-size: 0.82rem; color: #c2410c;">
                    <strong>Notice:</strong> This project is marked as Completed/Archived. Client access to tracking is expired and deactivated.
                </div>

                {{-- Access Limit Note --}}
                <div style="background: rgba(47, 109, 79, 0.08); border: 1px solid rgba(47, 109, 79, 0.2); border-radius: 8px; padding: 8px 12px; font-size: 0.78rem; color: var(--color-brand); display: flex; justify-content: space-between; align-items: center;">
                    <span>Daily Access Limit: <strong id="stc-limit-label">10 visits / day</strong> (auto-resets at midnight)</span>
                    <span id="stc-views-badge" style="font-weight: 600;">Used: 0/10</span>
                </div>

                {{-- Client ID Field --}}
                <div>
                    <label style="display: block; font-size: 0.74rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; color: var(--color-muted); margin-bottom: 4px;">
                        Client ID
                    </label>
                    <div style="display: flex; gap: 8px;">
                        <input type="text" id="stc-client-id" readonly style="flex: 1; height: 38px; padding: 0 12px; border-radius: 6px; border: 1px solid var(--color-border); background: var(--color-surface-alt); font-family: 'IBM Plex Mono', monospace; font-size: 0.92rem; font-weight: 700; color: var(--color-brand);">
                        <button type="button" class="btn" onclick="copyTextFromInput('stc-client-id', this)" style="height: 38px; padding: 0 14px; font-size: 0.82rem; font-weight: 600;">
                            Copy
                        </button>
                    </div>
                    <small style="display: block; font-size: 0.72rem; color: var(--color-muted); margin-top: 4px;">
                        Client can log in anytime using only this Client ID.
                    </small>
                </div>

                {{-- Direct Shareable Link --}}
                <div>
                    <label style="display: block; font-size: 0.74rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; color: var(--color-muted); margin-bottom: 4px;">
                        Shareable Tracking Link
                    </label>
                    <div style="display: flex; gap: 8px;">
                        <input type="text" id="stc-portal-url" readonly style="flex: 1; height: 38px; padding: 0 12px; border-radius: 6px; border: 1px solid var(--color-border); background: var(--color-surface-alt); font-size: 0.82rem; color: var(--color-text);">
                        <button type="button" class="btn" onclick="copyTextFromInput('stc-portal-url', this)" style="height: 38px; padding: 0 14px; font-size: 0.82rem; font-weight: 600;">
                            Copy
                        </button>
                    </div>
                    <small style="display: block; font-size: 0.72rem; color: var(--color-muted); margin-top: 4px;">
                        Direct link that redirects immediately to the client tracking page.
                    </small>
                </div>

                {{-- Quick Action: Copy Full Invitation --}}
                <div style="display: flex; gap: 8px; margin-top: 4px;">
                    <button type="button" class="btn" id="stc-copy-full-btn" onclick="copyFullInvitation()" style="width: 100%; height: 38px; display: inline-flex; align-items: center; justify-content: center; gap: 6px; font-size: 0.82rem; font-weight: 600;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                        Copy Invitation
                    </button>
                </div>

            </div>
        </div>

        {{-- Footer --}}
        <div style="padding: 14px 24px; border-top: 1px solid var(--color-border); background: var(--color-surface-alt); display: flex; justify-content: space-between; align-items: center;">
            <button type="button" class="btn" id="stc-regenerate-btn" onclick="regenerateCredentials()" style="font-size: 0.78rem; color: var(--color-muted);">
                Regenerate Credentials
            </button>
            <button type="button" class="btn btn-primary" onclick="closeSendToClientModal()" style="padding: 6px 18px; font-size: 0.82rem;">
                Done
            </button>
        </div>

    </div>
</div>

<style>
    @keyframes spin {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }
    @keyframes modalPop {
        from { transform: scale(0.95); opacity: 0; }
        to { transform: scale(1); opacity: 1; }
    }
</style>

<script>
    let currentStcProjectId = null;
    let currentStcData = null;

    function openSendToClientModal(projectId, projectName) {
        currentStcProjectId = projectId;
        const modal = document.getElementById('send-to-client-modal');
        const loading = document.getElementById('stc-loading');
        const content = document.getElementById('stc-content');
        const nameEl = document.getElementById('stc-project-name');

        if (nameEl) nameEl.textContent = projectName || 'Project Tracking Access';
        modal.style.display = 'flex';
        loading.style.display = 'flex';
        content.style.display = 'none';

        fetchCredentials(false);
    }

    function closeSendToClientModal() {
        const modal = document.getElementById('send-to-client-modal');
        if (modal) modal.style.display = 'none';
    }

    function fetchCredentials(regenerate = false) {
        if (!currentStcProjectId) return;

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const loading = document.getElementById('stc-loading');
        const content = document.getElementById('stc-content');

        loading.style.display = 'flex';
        content.style.display = 'none';

        fetch(`/projects/${currentStcProjectId}/send-to-client`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
            },
            body: JSON.stringify({ regenerate: regenerate })
        })
        .then(async res => {
            const data = await res.json();
            if (!res.ok) {
                throw new Error(data.message || 'Server error occurred');
            }
            return data;
        })
        .then(data => {
            currentStcData = data;
            loading.style.display = 'none';
            content.style.display = 'flex';

            document.getElementById('stc-client-id').value = data.client_id || '';
            document.getElementById('stc-portal-url').value = data.portal_url || '';

            const warningEl = document.getElementById('stc-completed-warning');
            if (warningEl) {
                warningEl.style.display = data.is_completed ? 'block' : 'none';
            }

            const limitLabel = document.getElementById('stc-limit-label');
            if (limitLabel && data.daily_access_limit !== undefined) {
                limitLabel.textContent = `${data.daily_access_limit} visits / day`;
            }

            const viewsBadge = document.getElementById('stc-views-badge');
            if (viewsBadge) {
                viewsBadge.textContent = `Used: ${data.today_views_count ?? 0}/${data.daily_access_limit ?? 10}`;
            }
        })
        .catch(err => {
            loading.style.display = 'none';
            alert('Failed to generate client credentials. Please try again.');
        });
    }

    function regenerateCredentials() {
        if (typeof window.customConfirm === 'function') {
            window.customConfirm({
                title: 'Regenerate Credentials',
                message: 'Are you sure you want to regenerate client credentials? The previous link will be refreshed.',
                confirmText: 'Regenerate',
                cancelText: 'Cancel',
                isWarning: true
            }, function() {
                fetchCredentials(true);
            });
        } else if (confirm('Are you sure you want to regenerate client credentials? The previous link will be refreshed.')) {
            fetchCredentials(true);
        }
    }

    function copyTextFromInput(inputId, btn) {
        const input = document.getElementById(inputId);
        if (!input) return;
        input.select();
        navigator.clipboard.writeText(input.value).then(() => {
            const originalText = btn.textContent;
            btn.textContent = 'Copied!';
            btn.style.color = '#15803d';
            setTimeout(() => {
                btn.textContent = originalText;
                btn.style.color = '';
            }, 1800);
        });
    }

    function copyFullInvitation() {
        if (!currentStcData) return;
        const clientName = currentStcData.client_name ? ` ${currentStcData.client_name}` : '';
        const message = `Hello${clientName},\n\nHere is your live tracking link for your project orders:\n🔗 ${currentStcData.portal_url}\n\nClient ID: ${currentStcData.client_id}\n\nDaily viewing limit: ${currentStcData.daily_access_limit} visits/day.\nPlantsguru`;
        
        navigator.clipboard.writeText(message).then(() => {
            const btn = document.getElementById('stc-copy-full-btn');
            if (btn) {
                const orig = btn.innerHTML;
                btn.innerHTML = 'Invitation Copied!';
                btn.style.color = '#15803d';
                setTimeout(() => {
                    btn.innerHTML = orig;
                    btn.style.color = '';
                }, 2000);
            }
        });
    }
</script>
