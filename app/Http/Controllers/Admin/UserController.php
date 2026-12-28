<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use App\Models\Warehouse;
use App\Support\BranchScope;
use App\Support\CompanyContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'role' => ['nullable', 'integer']]);

        $users = User::with(['role:id,name', 'branch:id,name'])
            ->worksIn(CompanyContext::id())
            ->when(BranchScope::locked(), fn ($q) => $q->where('branch_id', BranchScope::id()))
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('name', 'like', '%'.addcslashes($term, '%_\\').'%')
                ->orWhere('email', 'like', '%'.addcslashes($term, '%_\\').'%')
                ->orWhere('phone', 'like', '%'.addcslashes($term, '%_\\').'%')))
            ->when($filters['role'] ?? null, fn ($q, $id) => $q->where('role_id', $id))
            ->orderByDesc('is_admin')->orderBy('name')
            ->paginate(30)->withQueryString();

        return view('admin.users.index', ['users' => $users, 'roles' => Role::orderBy('name')->pluck('name', 'id'), 'filters' => $filters]);
    }

    public function create(Request $request)
    {
        $user = new User;
        $user->is_active = true;

        return view('admin.users.form', $this->formData($request, $user) + [
            'companyIds' => [CompanyContext::id()],
            'warehouseIds' => [],
        ]);
    }

    public function store(Request $request)
    {
        [$data, $flags, $companyIds, $warehouseIds] = $this->validated($request);

        $user = DB::transaction(function () use ($data, $flags, $companyIds, $warehouseIds) {
            $user = new User($data);
            $user->forceFill($flags)->save();
            $user->companies()->sync($companyIds);
            $user->warehouses()->sync($warehouseIds);

            return $user;
        });

        return redirect()->route('admin.users.index')->with('success', $user->name.' can now sign in.');
    }

    public function edit(Request $request, User $user)
    {
        $this->guard($request, $user);

        return view('admin.users.form', $this->formData($request, $user) + [
            'companyIds' => $user->companies()->pluck('companies.id')->all(),
            'warehouseIds' => $user->warehouses()->pluck('warehouses.id')->all(),
        ]);
    }

    public function update(Request $request, User $user)
    {
        $this->guard($request, $user);
        [$data, $flags, $companyIds, $warehouseIds] = $this->validated($request, $user);
        if (empty($data['password'])) {
            unset($data['password']);
        }
        // Nobody switches off or demotes their own account by accident.
        if ($user->is($request->user())) {
            $flags = ['is_active' => true, 'is_admin' => $user->is_admin];
        }

        DB::transaction(function () use ($user, $data, $flags, $companyIds, $warehouseIds) {
            $user->fill($data)->forceFill($flags)->save();
            // Only touch the companies the editor can see; memberships elsewhere stay.
            $visible = request()->user()->companyIds();
            $user->companies()->detach(array_diff($visible, $companyIds));
            $user->companies()->syncWithoutDetaching($companyIds);
            $user->warehouses()->sync($warehouseIds);
        });

        return redirect()->route('admin.users.index')->with('success', $user->name.' saved.');
    }

    public function destroy(Request $request, User $user)
    {
        $this->guard($request, $user);
        abort_if($user->is($request->user()), 422, 'You cannot delete your own account.');
        $user->delete();

        return back()->with('success', $user->name.' can no longer sign in. The account and its history are kept.');
    }

    public function profile(Request $request)
    {
        return view('admin.users.profile', ['user' => $request->user()]);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'regex:/^01[3-9]\d{8}$/'],
            'current_password' => ['nullable', 'required_with:password', 'current_password'],
            'password' => ['nullable', 'confirmed', Password::defaults()],
        ]);
        unset($data['current_password']);
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $user->update($data);

        return back()->with('success', 'Profile saved.');
    }

    protected function formData(Request $request, User $user): array
    {
        $me = $request->user();

        return [
            'user' => $user,
            'roles' => Role::orderBy('name')->get(['id', 'name', 'description']),
            'warehouses' => Warehouse::active()->get(['id', 'name', 'branch_id']),
            'companies' => Company::active()->whereIn('id', $me->companyIds())->get(['id', 'name']),
            'canGrantAdmin' => $me->is_admin,
        ];
    }

    /** @return array{0: array, 1: array, 2: list<int>, 3: list<int>} */
    protected function validated(Request $request, ?User $user = null): array
    {
        $me = $request->user();
        $companyId = CompanyContext::id();
        $makesAdmin = $me->is_admin && $request->boolean('is_admin');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users')->ignore($user)],
            'phone' => ['nullable', 'regex:/^01[3-9]\d{8}$/'],
            'role_id' => [$makesAdmin ? 'nullable' : 'required', 'integer', Rule::exists('roles', 'id')],
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('company_id', $companyId)->whereNull('deleted_at')],
            'companies' => ['required', 'array', 'min:1'],
            'companies.*' => ['integer', Rule::in($me->companyIds())],
            'warehouses' => ['nullable', 'array'],
            'warehouses.*' => ['integer', Rule::exists('warehouses', 'id')->where('company_id', $companyId)->whereNull('deleted_at')],
            'password' => [$user ? 'nullable' : 'required', 'confirmed', Password::defaults()],
        ], [], ['role_id' => 'role', 'branch_id' => 'branch']);

        $companyIds = array_map('intval', $data['companies']);
        $warehouseIds = array_map('intval', $data['warehouses'] ?? []);
        unset($data['companies'], $data['warehouses']);

        // A branch belongs to the current company, so someone tied to it must work there too.
        if (! empty($data['branch_id']) && ! in_array($companyId, $companyIds, true)) {
            $companyIds[] = $companyId;
        }
        // A branch manager can only add people to their own branch.
        if (BranchScope::locked()) {
            $data['branch_id'] = BranchScope::id();
        }
        $data['branch_id'] ??= null;

        $flags = ['is_active' => $request->boolean('is_active'), 'is_admin' => $makesAdmin || ($user?->is_admin && ! $me->is_admin)];

        return [$data, $flags, $companyIds, $warehouseIds];
    }

    /** People of other companies are not found; only a super admin may change a super admin. */
    protected function guard(Request $request, User $user): void
    {
        $visible = User::whereKey($user->id)->worksIn(CompanyContext::id())->exists();
        abort_unless($visible && BranchScope::allows($user->branch_id), 404);
        abort_if($user->is_admin && ! $request->user()->is_admin, 403, 'Only a super admin can change a super admin.');
    }
}
