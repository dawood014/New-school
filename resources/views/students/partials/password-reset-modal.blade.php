@if (auth()->user()->hasRole(['super_admin', 'school_admin']))
    <div id="password-reset-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/50 p-4">
        <div class="erp-card w-full max-w-lg p-5">
            <h3 class="text-lg font-semibold">Reset student password</h3>
            <p class="mt-2 text-sm text-slate-600">The current password cannot be viewed. Set a new password or generate a temporary one.</p>
            <dl class="mt-4 grid gap-2 text-sm">
                <div><dt class="text-slate-500">Student name</dt><dd id="reset-student-name">—</dd></div>
                <div><dt class="text-slate-500">Student ID</dt><dd id="reset-student-id">—</dd></div>
                <div><dt class="text-slate-500">Username or email</dt><dd id="reset-student-login">—</dd></div>
            </dl>
            <form id="password-reset-form" method="POST" class="mt-4 space-y-3">
                @csrf
                <label class="flex items-center gap-2 text-sm"><input type="radio" name="mode" value="generate" checked> Generate temporary password</label>
                <label class="flex items-center gap-2 text-sm"><input type="radio" name="mode" value="manual"> Enter new password</label>
                <div id="manual-password-fields" class="hidden space-y-3">
                    <input class="erp-input" type="password" name="password" placeholder="New password" autocomplete="new-password">
                    <input class="erp-input" type="password" name="password_confirmation" placeholder="Confirm new password" autocomplete="new-password">
                    <p class="text-xs text-slate-500">Use at least 8 characters with letters and numbers.</p>
                </div>
                <div class="flex justify-end gap-2">
                    <button class="erp-btn-secondary" type="button" id="password-reset-cancel">Cancel</button>
                    <button class="erp-btn" type="submit">Reset Password</button>
                </div>
            </form>
        </div>
    </div>
    <script>
        const modal = document.getElementById('password-reset-modal');
        const form = document.getElementById('password-reset-form');
        const manualFields = document.getElementById('manual-password-fields');
        document.querySelectorAll('[data-reset-password]').forEach(function (button) {
            button.addEventListener('click', function () {
                document.getElementById('reset-student-name').textContent = button.dataset.name;
                document.getElementById('reset-student-id').textContent = button.dataset.id;
                document.getElementById('reset-student-login').textContent = button.dataset.login || '—';
                form.action = button.dataset.action;
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            });
        });
        document.getElementById('password-reset-cancel').addEventListener('click', function () {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        });
        form.querySelectorAll('input[name="mode"]').forEach(function (input) {
            input.addEventListener('change', function () {
                manualFields.classList.toggle('hidden', form.mode.value !== 'manual');
            });
        });
    </script>
@endif
