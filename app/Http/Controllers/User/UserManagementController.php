<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserManagementController extends Controller
{
    public function index(Request $request)
    {
        $companyId = session('active_company_id', 1);
        $currentUser = Auth::user();

        $roles = DB::table('roles')
            ->where('is_active', 1)
            ->orderBy('id')
            ->get();

        $branchesQuery = DB::table('branches')->where('is_active', 1);
        if ($currentUser->branch_id !== null) {
            $branchesQuery->where('company_id', $companyId);
        }
        $branches = $branchesQuery->orderBy('branch_name')->get();

        $usersQuery = DB::table('users')
            ->leftJoin('roles', 'users.role_id', '=', 'roles.id')
            ->leftJoin('branches', 'users.branch_id', '=', 'branches.id')
            ->where(function ($q) use ($companyId, $currentUser) {
                $q->where('users.company_id', $companyId);
                if ($currentUser->branch_id === null) {
                    $q->orWhereNull('users.company_id');
                }
            })
            ->select(
                'users.id',
                'users.name',
                'users.email',
                'users.phone',
                'users.company_id',
                'users.branch_id',
                'users.role_id',
                'users.is_active',
                'users.created_at',
                'branches.branch_name',
                'roles.role_name',
                'roles.role_code'
            );

        if ($request->filled('q')) {
            $keyword = '%' . $request->q . '%';
            $usersQuery->where(function ($sub) use ($keyword) {
                $sub->where('users.name', 'like', $keyword)
                    ->orWhere('users.email', 'like', $keyword)
                    ->orWhere('users.phone', 'like', $keyword);
            });
        }

        if ($request->filled('role_id')) {
            $usersQuery->where('users.role_id', $request->role_id);
        }

        if ($request->filled('branch_id')) {
            $usersQuery->where('users.branch_id', $request->branch_id);
        }

        $users = $usersQuery->orderBy('users.id')->get();

        return view('users.index', compact('users', 'roles', 'branches'));
    }

    public function store(Request $request)
    {
        $companyId = session('active_company_id', 1);

        $validated = $request->validate([
            'name'      => ['required', 'string', 'max:150'],
            'email'     => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone'     => ['nullable', 'string', 'max:30'],
            'password'  => ['required', 'string', 'min:8'],
            'branch_id' => ['nullable', 'exists:branches,id'],
            'role_id'   => ['required', 'exists:roles,id'],
        ]);

        $targetCompanyId = $companyId;
        if (!empty($validated['branch_id'])) {
            $branch = DB::table('branches')->where('id', $validated['branch_id'])->first();
            $targetCompanyId = $branch->company_id;
        }

        DB::table('users')->insert([
            'company_id' => $targetCompanyId,
            'branch_id'  => $validated['branch_id'] ?: null,
            'role_id'    => $validated['role_id'],
            'name'       => $validated['name'],
            'email'      => $validated['email'],
            'phone'      => $validated['phone'],
            'password'   => Hash::make($validated['password']),
            'is_active'  => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Akun pengguna ' . $validated['name'] . ' berhasil ditambahkan!');
    }

    public function update(Request $request, int $id)
    {
        $validated = $request->validate([
            'name'      => ['required', 'string', 'max:150'],
            'email'     => ['required', 'email', 'max:150', 'unique:users,email,' . $id],
            'phone'     => ['nullable', 'string', 'max:30'],
            'password'  => ['nullable', 'string', 'min:8'],
            'branch_id' => ['nullable', 'exists:branches,id'],
            'role_id'   => ['required', 'exists:roles,id'],
        ]);

        $updateData = [
            'name'       => $validated['name'],
            'email'      => $validated['email'],
            'phone'      => $validated['phone'],
            'role_id'    => $validated['role_id'],
            'branch_id'  => $validated['branch_id'] ?: null,
            'updated_at' => now(),
        ];

        if (!empty($validated['branch_id'])) {
            $branch = DB::table('branches')->where('id', $validated['branch_id'])->first();
            $updateData['company_id'] = $branch->company_id;
        }

        if (!empty($validated['password'])) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        DB::table('users')->where('id', $id)->update($updateData);

        return back()->with('success', 'Data pengguna ' . $validated['name'] . ' berhasil diperbarui!');
    }

    public function toggleStatus(int $id)
    {
        if (Auth::id() === $id) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri yang sedang login.');
        }

        $user = DB::table('users')->where('id', $id)->first();
        if (!$user) {
            return back()->with('error', 'Pengguna tidak ditemukan.');
        }

        $newStatus = $user->is_active ? 0 : 1;

        DB::table('users')->where('id', $id)->update([
            'is_active'  => $newStatus,
            'updated_at' => now(),
        ]);

        $statusLabel = $newStatus ? 'diaktifkan kembali' : 'dinonaktifkan';
        return back()->with('success', "Akun {$user->name} berhasil {$statusLabel}.");
    }
}
