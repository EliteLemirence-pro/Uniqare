<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Uniqare — Sign In</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 min-h-screen flex items-center justify-center p-4">
    @php
        $initialTab = in_array(old('active_tab'), ['patient', 'admin', 'register'])
            ? old('active_tab')
            : 'patient';
    @endphp

    <div id="auth-card" data-initial-tab="{{ $initialTab }}"
        class="w-full max-w-md bg-white rounded-3xl shadow-sm border border-slate-100 p-6 sm:p-8">
        <!-- Brand -->
        <div class="flex items-center justify-between mb-6">
            <div class="flex items-center gap-2">
                <div class="w-9 h-9 rounded-xl bg-teal-700 text-white flex items-center justify-center font-bold text-lg">U</div>
                <span class="text-xl font-bold text-slate-900">Uniqare</span>
            </div>
            <span class="text-xs font-medium text-slate-500 bg-slate-100 px-3 py-1 rounded-full">Personal Care Hub</span>
        </div>

        <!-- 3-Tab Switcher -->
        <div class="grid grid-cols-3 bg-slate-100 p-1 rounded-xl mb-6 gap-1">
            <button type="button" id="tab-patient" onclick="switchTab('patient')"
                class="py-2 text-xs sm:text-sm font-semibold rounded-lg transition">
                Patient
            </button>
            <button type="button" id="tab-admin" onclick="switchTab('admin')"
                class="py-2 text-xs sm:text-sm font-semibold rounded-lg transition">
                Admin
            </button>
            <button type="button" id="tab-register" onclick="switchTab('register')"
                class="py-2 text-xs sm:text-sm font-semibold rounded-lg transition">
                Register
            </button>
        </div>

        <!-- Validation / Auth Errors -->
        @if ($errors->any())
            <div class="mb-4 rounded-xl bg-rose-50 border border-rose-200 p-3 text-sm text-rose-700">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Login Panel (Shared for Patient & Admin tabs) -->
        <div id="panel-login" class="space-y-4">
            <div>
                <h1 id="login-heading" class="text-2xl font-bold text-slate-900">Patient sign in</h1>
                <p id="login-subtitle" class="text-sm text-slate-500 mt-1">
                    Sign in to access your care schedule, prescriptions, and digital health wallet.
                </p>
            </div>

            <!-- Instant Demo Login Button (Local Only) -->
            @if (app()->environment('local'))
                <form method="POST" action="{{ route('demo.login') }}" class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-3">
                    @csrf
                    <input type="hidden" id="demo-role-input" name="role" value="patient">
                    <div class="flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Local Demo Mode</p>
                            <p id="demo-account-label" class="text-xs text-slate-600 truncate">chris.peacock@uniqare.health</p>
                        </div>
                        <button type="submit" id="demo-submit-btn"
                            class="shrink-0 px-3.5 py-2 rounded-xl text-xs font-semibold text-white bg-teal-700 hover:bg-teal-800 transition">
                            Instant Login
                        </button>
                    </div>
                </form>
            @endif

            <!-- Standard Email & Password Login -->
            <form method="POST" action="{{ route('login.submit') }}" class="space-y-4">
                @csrf
                <input type="hidden" id="login-active-tab" name="active_tab" value="patient">

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Email or Health ID</label>
                    <input type="email" id="login-email-input" name="email"
                        value="{{ old('active_tab') !== 'register' ? old('email') : '' }}" required
                        placeholder="chris.peacock@uniqare.health"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-600">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Password</label>
                    <input type="password" name="password" required placeholder="••••••••"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-600">
                </div>

                <button type="submit" id="login-submit-btn"
                    class="w-full bg-teal-700 hover:bg-teal-800 text-white font-semibold py-3 rounded-xl shadow-sm transition">
                    Sign In as Patient
                </button>
            </form>
        </div>

        <!-- Register Panel -->
        <form id="panel-register" method="POST" action="{{ route('register.submit') }}" class="hidden space-y-4">
            @csrf
            <input type="hidden" name="active_tab" value="register">

            <div>
                <h1 class="text-2xl font-bold text-slate-900">Create your account</h1>
                <p class="text-sm text-slate-500 mt-1">Set up your digital health wallet, e-referrals, and emergency care circle.</p>
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Full Legal Name</label>
                <input type="text" name="full_name" value="{{ old('full_name') }}" required
                    placeholder="Christopher Peacock"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-600">
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Email or Health ID</label>
                <input type="email" name="email" value="{{ old('active_tab') === 'register' ? old('email') : '' }}" required
                    placeholder="name@uniqare.health"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-600">
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Password</label>
                <input type="password" name="password" required minlength="6"
                    placeholder="Minimum 6 characters"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-600">
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Emergency Contact Number</label>
                <input type="text" name="emergency_contact_phone" value="{{ old('emergency_contact_phone') }}"
                    placeholder="+60 12-920 4418"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-600">
            </div>

            <button type="submit"
                class="w-full bg-teal-700 hover:bg-teal-800 text-white font-semibold py-3 rounded-xl shadow-sm transition">
                Create Uniqare Account
            </button>
        </form>
    </div>

    <script>
        function switchTab(tab) {
            const isRegister = tab === 'register';
            const isAdmin = tab === 'admin';

            const tabBase = 'py-2 text-xs sm:text-sm font-semibold rounded-lg transition';
            const inactiveClass = tabBase + ' text-slate-500 hover:text-slate-700';

            document.getElementById('tab-patient').className = tab === 'patient'
                ? tabBase + ' bg-white text-teal-800 shadow-sm'
                : inactiveClass;
            document.getElementById('tab-admin').className = isAdmin
                ? tabBase + ' bg-white text-slate-900 shadow-sm'
                : inactiveClass;
            document.getElementById('tab-register').className = isRegister
                ? tabBase + ' bg-white text-teal-800 shadow-sm'
                : inactiveClass;

            document.getElementById('panel-login').classList.toggle('hidden', isRegister);
            document.getElementById('panel-register').classList.toggle('hidden', !isRegister);

            if (!isRegister) {
                document.getElementById('login-active-tab').value = tab;
                document.getElementById('login-heading').textContent = isAdmin ? 'Admin sign in' : 'Patient sign in';
                document.getElementById('login-subtitle').textContent = isAdmin
                    ? 'Manage specialists, patient appointments, and health records.'
                    : 'Sign in to access your care schedule, prescriptions, and digital health wallet.';
                document.getElementById('login-email-input').placeholder = isAdmin
                    ? 'admin@uniqare.health'
                    : 'chris.peacock@uniqare.health';

                const submitBtn = document.getElementById('login-submit-btn');
                submitBtn.textContent = isAdmin ? 'Sign In as Admin' : 'Sign In as Patient';
                submitBtn.className = isAdmin
                    ? 'w-full bg-slate-900 hover:bg-slate-800 text-white font-semibold py-3 rounded-xl shadow-sm transition'
                    : 'w-full bg-teal-700 hover:bg-teal-800 text-white font-semibold py-3 rounded-xl shadow-sm transition';

                const demoRoleInput = document.getElementById('demo-role-input');
                if (demoRoleInput) {
                    demoRoleInput.value = tab;
                    document.getElementById('demo-account-label').textContent = isAdmin
                        ? 'admin@uniqare.health'
                        : 'chris.peacock@uniqare.health';
                    document.getElementById('demo-submit-btn').className = isAdmin
                        ? 'shrink-0 px-3.5 py-2 rounded-xl text-xs font-semibold text-white bg-slate-900 hover:bg-slate-800 transition'
                        : 'shrink-0 px-3.5 py-2 rounded-xl text-xs font-semibold text-white bg-teal-700 hover:bg-teal-800 transition';
                }
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            const initial = document.getElementById('auth-card').dataset.initialTab || 'patient';
            switchTab(initial);
        });
    </script>
</body>
</html>