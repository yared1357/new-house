<footer class="mt-auto w-full shrink-0 border-t border-slate-200 bg-white px-5 py-5 text-center text-xs text-slate-500 md:px-8">
    <p>
        &copy; <?= date('Y') ?> <?= htmlspecialchars($adminBranding['site_name'] ?? $siteBranding['site_name'] ?? 'Website', ENT_QUOTES, 'UTF-8') ?>.
        All rights reserved.
        <span class="mx-1 text-slate-300">|</span>
        <span class="font-semibold text-blue-600">Y-Global System Solution</span>
    </p>
</footer>

<dialog id="adminConfirmDialog" class="m-auto w-[calc(100%-2rem)] max-w-md rounded-2xl border-0 bg-white p-0 text-slate-900 shadow-2xl backdrop:bg-slate-950/50">
    <div class="p-5 text-center sm:p-7">
        <div class="mx-auto mb-5 flex h-12 w-12 items-center justify-center rounded-full bg-red-50 text-red-600">
            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v4m0 4h.01M10.29 3.86 1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
            </svg>
        </div>
        <h2 id="adminConfirmTitle" class="text-center text-lg font-bold">Are you sure?</h2>
        <p id="adminConfirmMessage" class="mt-2 text-center text-sm leading-6 text-slate-600"></p>
        <div class="mt-7 flex flex-row gap-3">
            <button type="button" id="adminConfirmCancel" class="min-w-0 flex-1 rounded-xl border border-slate-200 px-3 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-4 focus:ring-slate-100">
                Cancel
            </button>
            <button type="button" id="adminConfirmProceed" class="min-w-0 flex-1 rounded-xl bg-red-600 px-3 py-2.5 text-sm font-semibold text-white transition hover:bg-red-700 focus:outline-none focus:ring-4 focus:ring-red-200">
                Yes, continue
            </button>
        </div>
    </div>
</dialog>

<script src="../assets/pwa-register.js?v=20261205-2" data-pwa-admin defer></script>
<script>
    (() => {
        const dialog = document.getElementById('adminConfirmDialog');
        const message = document.getElementById('adminConfirmMessage');
        const cancelButton = document.getElementById('adminConfirmCancel');
        const proceedButton = document.getElementById('adminConfirmProceed');
        let pendingForm = null;
        let pendingSubmitter = null;
        let pendingLink = null;
        let pendingCheckbox = null;
        let approvedForm = null;
        let trigger = null;

        function openConfirmation(element, form = null, submitter = null, checkbox = null) {
            trigger = element;
            pendingForm = form;
            pendingSubmitter = submitter;
            pendingLink = element instanceof HTMLAnchorElement ? element : null;
            pendingCheckbox = checkbox;
            message.textContent = element.dataset.confirmMessage || 'Please confirm that you want to continue.';
            dialog.showModal();
            cancelButton.focus();
        }

        function closeConfirmation() {
            dialog.close();
            pendingForm = null;
            pendingSubmitter = null;
            pendingLink = null;
            pendingCheckbox = null;
            if (trigger && trigger.isConnected) {
                trigger.focus();
            }
            trigger = null;
        }

        document.addEventListener('submit', event => {
            const form = event.target;
            if (!(form instanceof HTMLFormElement) || !form.dataset.confirmMessage) {
                return;
            }
            if (approvedForm === form) {
                approvedForm = null;
                return;
            }
            event.preventDefault();
            openConfirmation(form, form, event.submitter);
        });

        document.addEventListener('click', event => {
            const checkbox = event.target.closest('input[type="checkbox"][data-confirm-message]');
            if (checkbox && checkbox.checked && !event.defaultPrevented) {
                event.preventDefault();
                openConfirmation(checkbox, null, null, checkbox);
                return;
            }
            const link = event.target.closest('a[data-confirm-message]');
            if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                return;
            }
            event.preventDefault();
            openConfirmation(link);
        });

        cancelButton.addEventListener('click', closeConfirmation);
        dialog.addEventListener('click', event => {
            if (event.target === dialog) {
                closeConfirmation();
            }
        });
        dialog.addEventListener('cancel', event => {
            event.preventDefault();
            closeConfirmation();
        });
        proceedButton.addEventListener('click', () => {
            if (pendingCheckbox) {
                const checkbox = pendingCheckbox;
                closeConfirmation();
                checkbox.checked = true;
                checkbox.focus();
            } else if (pendingForm) {
                const form = pendingForm;
                const submitter = pendingSubmitter;
                pendingForm = null;
                pendingSubmitter = null;
                approvedForm = form;
                dialog.close();
                if (submitter && submitter.isConnected) {
                    form.requestSubmit(submitter);
                } else {
                    form.requestSubmit();
                }
            } else if (pendingLink) {
                const href = pendingLink.href;
                closeConfirmation();
                window.location.assign(href);
            }
        });
    })();
</script>