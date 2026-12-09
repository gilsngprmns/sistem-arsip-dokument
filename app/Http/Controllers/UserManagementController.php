<?php

namespace App\Http\Controllers;

use App\Models\Seksi;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class UserManagementController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = [
            'q' => $request->string('q')->toString(),
            'role' => $request->string('role')->toString(),
            'status' => $request->string('status')->toString(),
            'seksi_id' => $request->string('seksi_id')->toString(),
        ];

        $users = User::query()
            ->with('seksi:id,nama_seksi')
            ->when($filters['q'] !== '', fn ($query) => $query->where(function ($query) use ($filters) {
                $query->where('name', 'like', "%{$filters['q']}%")
                    ->orWhere('email', 'like', "%{$filters['q']}%");
            }))
            ->when(in_array($filters['role'], ['admin', 'staf'], true), fn ($query) => $query->where('role', $filters['role']))
            ->when($filters['status'] === 'aktif', fn ($query) => $query->where('is_active', true))
            ->when($filters['status'] === 'nonaktif', fn ($query) => $query->where('is_active', false))
            ->when(
                $filters['seksi_id'] !== '' && ctype_digit($filters['seksi_id']),
                fn ($query) => $query->where('seksi_id', (int) $filters['seksi_id']),
            )
            ->when($filters['seksi_id'] === 'none', fn ($query) => $query->whereNull('seksi_id'))
            ->orderByRaw("CASE role WHEN 'admin' THEN 1 WHEN 'staf' THEN 2 ELSE 3 END ASC")
            ->oldest('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Users/Index', [
            'users' => $users,
            'seksiList' => Seksi::query()->orderByOrganisasi()->get(['id', 'nama_seksi']),
            'filters' => $filters,
            'activeAdminCount' => User::query()
                ->where('role', 'admin')
                ->where('is_active', true)
                ->count(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['name' => $this->normalizeName($request->input('name', ''))]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => [
                'required',
                'string',
                'min:10',
                'regex:/^(?=.*[A-Z])(?=.*[a-z])(?=.*\d)(?=.*[!@#$%^&*?_-]).{10,}$/',
            ],
            'role' => ['required', Rule::in(['admin', 'staf'])],
            'seksi_id' => [
                Rule::requiredIf(fn () => $request->input('role') === 'staf'),
                'nullable',
                'exists:seksi,id',
            ],
            'is_active' => ['boolean'],
        ], [
            'name.required' => __('messages.user.name_required'),
            'email.required' => __('messages.user.email_required'),
            'email.email' => __('messages.user.email_invalid'),
            'email.unique' => __('messages.user.email_taken'),
            'password.required' => __('messages.user.password_required'),
            'password.min' => __('messages.user.password_requirements'),
            'password.regex' => __('messages.user.password_requirements'),
            'role.required' => __('messages.user.role_required'),
            'seksi_id.required' => __('messages.user.section_required'),
        ]);

        if ($this->nameExists(mb_strtolower($validated['name'] ?? ''))) {
            return back()->withErrors([
                'name' => 'Nama Lengkap sudah terdaftar di sistem.',
            ])->onlyInput(['name', 'email', 'password', 'role', 'seksi_id', 'is_active']);
        }

        // Password tidak boleh memuat bagian dari Nama Lengkap atau bagian depan Email
        $nameLower = mb_strtolower($validated['name'] ?? '');
        $emailPrefix = mb_strtolower((explode('@', $validated['email'] ?? '')[0] ?? ''));
        $passwordPlain = $request->input('password', '');
        if ($nameLower && str_contains(mb_strtolower($passwordPlain), $nameLower)) {
            return back()->withErrors([
                'password' => __('messages.user.password_contains_name'),
            ])->onlyInput(['name', 'email', 'password', 'role', 'seksi_id', 'is_active']);
        }
        if ($emailPrefix && mb_strlen($emailPrefix) >= 4 && str_contains(mb_strtolower($passwordPlain), $emailPrefix)) {
            return back()->withErrors([
                'password' => __('messages.user.password_contains_email'),
            ])->onlyInput(['name', 'email', 'password', 'role', 'seksi_id', 'is_active']);
        }

        if (($validated['role'] ?? null) === 'admin' && blank($validated['seksi_id'] ?? null)) {
            $validated['seksi_id'] = null;
        }

        $validated['password'] = Hash::make($validated['password']);
        User::create($validated);

        return redirect()->route('users.index')->with('success', __('messages.user.created'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $request->merge(['name' => $this->normalizeName($request->input('name', ''))]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in(['admin', 'staf'])],
            'seksi_id' => [
                Rule::requiredIf(fn () => $request->input('role') === 'staf'),
                'nullable',
                'exists:seksi,id',
            ],
            'is_active' => ['boolean'],
        ], [
            'name.required' => __('messages.user.name_required'),
            'email.required' => __('messages.user.email_required'),
            'email.email' => __('messages.user.email_invalid'),
            'email.unique' => __('messages.user.email_taken'),
            'role.required' => __('messages.user.role_required'),
            'seksi_id.required' => __('messages.user.section_required'),
        ]);

        if ($this->nameExists(mb_strtolower($validated['name'] ?? ''), $user->id)) {
            return back()->withErrors([
                'name' => __('messages.user.name_exists'),
            ])->onlyInput(['name', 'email', 'role', 'seksi_id', 'is_active']);
        }

        if (($validated['role'] ?? null) === 'admin' && blank($validated['seksi_id'] ?? null)) {
            $validated['seksi_id'] = null;
        }

        $willDeactivate = ($validated['is_active'] ?? true) === false;
        $willDemote = ($validated['role'] ?? '') !== 'admin' && $user->role === 'admin';

        if ($user->is($request->user()) && $willDeactivate) {
            return back()->withErrors(['is_active' => __('messages.user.self_deactivate')]);
        }

        if (($willDeactivate || $willDemote) && $this->isLastActiveAdmin($user)) {
            return back()->withErrors([
                'user' => __('messages.user.last_admin_demote'),
            ]);
        }

        $wasInactive = ! $user->is_active;
        $willActivate = ($validated['is_active'] ?? false) === true;

        $user->update($validated);

        // Recovery dari lockout brute-force: wajib reset counter saat
        // admin mengaktifkan kembali akun yang sedang nonaktif.
        if ($wasInactive && $willActivate) {
            $user->login_attempts = 0;
            $user->save();

            return redirect()->route('users.index')
                ->with('success', __('messages.user.updated'))
                ->with('recovery', true)
                ->with('recovery_email', $user->email);
        }

        return redirect()->route('users.index')->with('success', __('messages.user.updated'));
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'password' => [
                'required',
                'string',
                'min:10',
                'confirmed',
                'regex:/^(?=.*[A-Z])(?=.*[a-z])(?=.*\d)(?=.*[!@#$%^&*?_-]).{10,}$/',
            ],
        ], [
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => __('messages.user.password_requirements'),
            'password.regex' => __('messages.user.password_requirements'),
            'password.confirmed' => __('validation.confirmed', ['attribute' => __('validation.attributes.password')]),
        ]);

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()->route('users.index')->with('success', __('messages.user.password_reset', ['name' => $user->name]));
    }

    public function activate(User $user): RedirectResponse
    {
        $user->update(['is_active' => true]);

        return redirect()->route('users.index')->with('success', __('messages.user.activated'));
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['user' => __('messages.user.self_deactivate')]);
        }

        if ($this->isLastActiveAdmin($user)) {
            return back()->withErrors(['user' => __('messages.user.last_admin')]);
        }

        $user->update(['is_active' => false]);

        return redirect()->route('users.index')->with('success', __('messages.user.deactivated'));
    }

    public function forceDelete(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['user' => __('messages.user.self_delete')]);
        }

        $user->forceDelete();

        return redirect()->route('users.index')->with('danger', __('messages.user.deleted'));
    }

    public function destroyBulk(Request $request): RedirectResponse
    {
        $ids = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'required|integer|exists:users,id',
        ])['ids'];

        $userCount = count($ids);
        $deleted = User::whereIn('id', $ids)->delete();

        session()->flash('activity_log_metadata', [
            'jenis' => 'hapus_pengguna',
            'status' => 'sukses',
            'jumlah_dihapus' => $deleted,
            'ids' => $ids,
        ]);

        return redirect()->route('users.index')
            ->with('danger', __('messages.user.bulk_deleted', ['count' => $deleted]));
    }

    protected function isLastActiveAdmin(User $user): bool
    {
        if ($user->role !== 'admin' || ! $user->is_active) {
            return false;
        }

        return User::query()
            ->where('role', 'admin')
            ->where('is_active', true)
            ->whereKeyNot($user->id)
            ->doesntExist();
    }

    protected function normalizeName(?string $name): string
    {
        return trim(preg_replace('/\s+/u', ' ', $name ?? ''));
    }

    protected function nameExists(string $lowerName, ?int $ignoreUserId = null): bool
    {
        if ($lowerName === '') {
            return false;
        }

        $query = User::query()->whereRaw("LOWER(name) = ?", [$lowerName]);

        if ($ignoreUserId !== null) {
            $query->whereKeyNot($ignoreUserId);
        }

        return $query->exists();
    }
}
