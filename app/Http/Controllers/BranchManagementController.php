<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class BranchManagementController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Administration/Branches/Index', [
            'branches' => Branch::query()
                ->withCount('users')
                ->with('users:id,name,email,default_branch_id')
                ->orderBy('name')
                ->paginate(20)
                ->through(fn (Branch $branch) => [
                    'id' => $branch->id,
                    'name' => $branch->name,
                    'code' => $branch->code,
                    'branch_type' => $branch->branch_type,
                    'phone' => $branch->phone,
                    'email' => $branch->email,
                    'city' => $branch->city,
                    'state' => $branch->state,
                    'is_active' => $branch->is_active,
                    'users_count' => $branch->users_count,
                    'users' => $branch->users->map(fn (User $user) => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                        'is_primary' => (bool) $user->pivot->is_primary,
                        'is_default' => $user->default_branch_id === $branch->id,
                    ])->values(),
                ]),
            'users' => User::query()->where('is_active', true)->orderBy('name')
                ->get(['id', 'name', 'email']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $branch = DB::transaction(fn () => Branch::create($data));
        $this->audit($request, 'branch.created', $branch, null, $branch->only([
            'name', 'code', 'branch_type', 'phone', 'email', 'gstin', 'city', 'state', 'is_active',
        ]));

        return back()->with('success', 'Branch created successfully.');
    }

    public function update(Request $request, Branch $branch): RedirectResponse
    {
        $data = $this->validated($request, $branch);
        $before = $branch->only(array_keys($data));

        DB::transaction(fn () => $branch->update($data));
        $this->audit($request, 'branch.updated', $branch, $before, $branch->only(array_keys($data)));

        return back()->with('success', 'Branch updated successfully.');
    }

    public function toggleActive(Request $request, Branch $branch): RedirectResponse
    {
        $next = ! $branch->is_active;
        $before = ['is_active' => $branch->is_active];
        $branch->update(['is_active' => $next]);
        $this->audit($request, $next ? 'branch.activated' : 'branch.deactivated', $branch, $before, [
            'is_active' => $next,
        ]);

        return back()->with('success', $next ? 'Branch activated.' : 'Branch deactivated.');
    }

    public function assignUsers(Request $request, Branch $branch): RedirectResponse
    {
        $data = $request->validate([
            'user_ids' => ['present', 'array'],
            'user_ids.*' => ['integer', 'distinct', Rule::exists('users', 'id')->where('is_active', true)],
            'primary_user_id' => ['nullable', 'integer', Rule::in($request->input('user_ids', []))],
        ]);

        DB::transaction(function () use ($branch, $data): void {
            $sync = [];
            foreach ($data['user_ids'] as $userId) {
                $sync[$userId] = ['is_primary' => (int) $userId === (int) ($data['primary_user_id'] ?? 0)];
            }

            $branch->users()->sync($sync);

            User::query()->where('default_branch_id', $branch->id)
                ->whereNotIn('id', $data['user_ids'] ?: [0])
                ->update(['default_branch_id' => null]);

            if (! empty($data['primary_user_id'])) {
                User::query()->whereKey($data['primary_user_id'])->update([
                    'default_branch_id' => $branch->id,
                ]);
            }
        });

        $this->audit($request, 'branch.users_assigned', $branch, null, [
            'user_ids' => array_values($data['user_ids']),
            'primary_user_id' => $data['primary_user_id'] ?? null,
        ]);

        return back()->with('success', 'Branch user assignments updated.');
    }

    private function validated(Request $request, ?Branch $branch = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'alpha_dash', 'max:30', Rule::unique('branches', 'code')->ignore($branch?->id)],
            'branch_type' => ['required', Rule::in(['showroom', 'service_center', 'warehouse', 'head_office'])],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'gstin' => ['nullable', 'string', 'size:15'],
            'address_line_1' => ['nullable', 'string', 'max:255'],
            'address_line_2' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:12'],
            'country_code' => ['required', 'string', 'size:2'],
        ]);
    }

    private function audit(Request $request, string $event, Branch $branch, ?array $old, ?array $new): void
    {
        AuditLog::create([
            'user_id' => $request->user()->id,
            'event' => $event,
            'auditable_type' => Branch::class,
            'auditable_id' => $branch->id,
            'old_values' => $old,
            'new_values' => $new,
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 1000),
            'created_at' => now(),
        ]);
    }
}
