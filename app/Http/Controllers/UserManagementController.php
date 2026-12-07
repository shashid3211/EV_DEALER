<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class UserManagementController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Administration/Users/Index', [
            'users' => User::query()
                ->with(['roles:id,name', 'branches:id,name,code', 'defaultBranch:id,name,code'])
                ->orderBy('name')
                ->paginate(20)
                ->through(fn (User $user) => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'is_active' => $user->is_active,
                    'roles' => $user->roles->pluck('name')->values(),
                    'created_at' => $user->created_at?->toDateString(),
                    'branches' => $user->branches->map(fn (Branch $branch) => [
                        'id' => $branch->id, 'name' => $branch->name, 'code' => $branch->code,
                    ])->values(),
                    'default_branch_id' => $user->default_branch_id,
                ]),
            'roles' => Role::query()->where('guard_name', 'web')->orderBy('name')->pluck('name'),
            'branches' => Branch::query()->where('is_active', true)->orderBy('name')
                ->get(['id', 'name', 'code']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedUser($request, true);
        $this->authorizeOwnerRoleAssignment($request, $data['role']);

        DB::transaction(function () use ($request, $data): void {
            $user = User::create([
                'name' => $data['name'],
                'email' => strtolower($data['email']),
                'password' => Hash::make($data['password']),
                'is_active' => true,
                'default_branch_id' => $data['default_branch_id'] ?? null,
            ]);
            $user->syncRoles([$data['role']]);
            $this->syncBranches($user, $data['branch_ids']);
            $this->audit($request, 'user.created', $user, null, [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $data['role'],
                'is_active' => true,
                'branch_ids' => $data['branch_ids'],
                'default_branch_id' => $data['default_branch_id'] ?? null,
            ]);
        });

        return back()->with('success', 'User account created.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $this->validatedUser($request, false, $user);
        $this->authorizeOwnerRoleAssignment($request, $data['role']);
        abort_if($user->hasRole('Owner') && $data['role'] !== 'Owner', 422, 'The Owner role cannot be removed through this screen.');

        DB::transaction(function () use ($request, $user, $data): void {
            $before = [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->roles->pluck('name')->first(),
                'branch_ids' => $user->branches()->pluck('branches.id')->all(),
                'default_branch_id' => $user->default_branch_id,
            ];
            $user->update([
                'name' => $data['name'],
                'email' => strtolower($data['email']),
                'default_branch_id' => $data['default_branch_id'] ?? null,
            ]);
            $user->syncRoles([$data['role']]);
            $this->syncBranches($user, $data['branch_ids']);
            $this->audit($request, 'user.updated', $user, $before, [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $data['role'],
                'branch_ids' => $data['branch_ids'],
                'default_branch_id' => $data['default_branch_id'] ?? null,
            ]);
        });

        return back()->with('success', 'User account updated.');
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        abort_if($request->user()->is($user), 422, 'You cannot deactivate your own account.');
        abort_if($user->hasRole('Owner'), 422, 'Owner accounts cannot be deactivated here.');

        $previous = $user->is_active;
        $user->forceFill(['is_active' => ! $user->is_active])->save();
        $this->audit($request, $user->is_active ? 'user.activated' : 'user.deactivated', $user,
            ['is_active' => $previous], ['is_active' => $user->is_active]);

        return back()->with('success', $user->is_active ? 'User activated.' : 'User deactivated.');
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'password' => ['required', 'confirmed', Password::min(12)->letters()->mixedCase()->numbers()->symbols()],
        ]);

        $user->forceFill([
            'password' => Hash::make($data['password']),
            'remember_token' => \Illuminate\Support\Str::random(60),
        ])->save();
        DB::table('sessions')->where('user_id', $user->id)->delete();
        $this->audit($request, 'user.password_reset', $user, null, ['sessions_revoked' => true]);

        return back()->with('success', 'Password reset successfully. Existing sessions have been revoked.');
    }

    private function authorizeOwnerRoleAssignment(Request $request, string $role): void
    {
        abort_if($role === 'Owner' && ! $request->user()->hasRole('Owner'), 403,
            'Only an existing Owner can grant the Owner role.');
    }

    private function validatedUser(Request $request, bool $creating, ?User $user = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'role' => ['required', 'string', Rule::exists('roles', 'name')->where('guard_name', 'web')],
            'branch_ids' => ['present', 'array'],
            'branch_ids.*' => [
                'integer', 'distinct',
                Rule::exists('branches', 'id')->where('is_active', true),
            ],
            'default_branch_id' => ['nullable', 'integer', Rule::in($request->input('branch_ids', []))],
            ...($creating ? [
                'password' => ['required', 'confirmed', Password::min(12)->letters()->mixedCase()->numbers()->symbols()],
            ] : []),
        ]);

        return $data;
    }

    /**
     * Keep the branch-level primary-staff flag intact; it is distinct from a
     * user's default branch. This endpoint only manages the user's memberships.
     */
    private function syncBranches(User $user, array $branchIds): void
    {
        $current = $user->branches()->get()->keyBy('id');
        $sync = [];
        foreach ($branchIds as $branchId) {
            $sync[$branchId] = [
                'is_primary' => (bool) ($current->get($branchId)?->pivot?->is_primary ?? false),
            ];
        }
        $user->branches()->sync($sync);
    }

    private function audit(Request $request, string $event, User $user, ?array $old, ?array $new): void
    {
        AuditLog::create([
            'user_id' => $request->user()?->id,
            'event' => $event,
            'auditable_type' => User::class,
            'auditable_id' => $user->id,
            'old_values' => $old,
            'new_values' => $new,
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 1000),
            'created_at' => now(),
        ]);
    }
}
