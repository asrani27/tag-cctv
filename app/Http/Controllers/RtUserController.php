<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RtUserController extends Controller
{
    public function index(Request $request): View
    {
        $query = User::query()
            ->where('role', User::ROLE_RT)
            ->where('kelurahan_user_id', $request->user()->id)
            ->withCount('usulans')
            ->latest();

        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        return view('rt-users.index', [
            'rtUsers' => $query->paginate(10)->withQueryString(),
            'search' => $search,
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        if ($request->user()->hasDefaultPassword()) {
            return $this->redirectToPasswordChange();
        }

        return view('rt-users.create');
    }

    public function store(Request $request): RedirectResponse
    {
        if ($request->user()->hasDefaultPassword()) {
            return $this->redirectToPasswordChange();
        }

        $validated = $request->validate($this->rules());

        $rtUser = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => User::ROLE_RT,
            'kelurahan_user_id' => $request->user()->id,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('rt-users.index')
            ->with('success', "Pengguna RT {$rtUser->name} berhasil ditambahkan.");
    }

    public function edit(Request $request, User $rtUser): View|RedirectResponse
    {
        if ($request->user()->hasDefaultPassword()) {
            return $this->redirectToPasswordChange();
        }

        $this->ensureManagedByKelurahan($request, $rtUser);

        return view('rt-users.edit', ['rtUser' => $rtUser]);
    }

    public function update(Request $request, User $rtUser): RedirectResponse
    {
        if ($request->user()->hasDefaultPassword()) {
            return $this->redirectToPasswordChange();
        }

        $this->ensureManagedByKelurahan($request, $rtUser);

        $validated = $request->validate($this->rules($rtUser));

        $rtUser->name = $validated['name'];
        $rtUser->email = $validated['email'];
        if (! empty($validated['password'])) {
            $rtUser->password = Hash::make($validated['password']);
        }
        $rtUser->is_active = $request->boolean('is_active');
        $rtUser->save();

        return redirect()
            ->route('rt-users.index')
            ->with('success', "Data pengguna RT {$rtUser->name} berhasil diperbarui.");
    }

    public function toggleStatus(Request $request, User $rtUser): RedirectResponse
    {
        if ($request->user()->hasDefaultPassword()) {
            return $this->redirectToPasswordChange();
        }

        $this->ensureManagedByKelurahan($request, $rtUser);

        $rtUser->is_active = ! $rtUser->is_active;
        $rtUser->save();

        $status = $rtUser->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('rt-users.index')
            ->with('success', "Akun RT {$rtUser->name} berhasil {$status}.");
    }

    public function destroy(Request $request, User $rtUser): RedirectResponse
    {
        if ($request->user()->hasDefaultPassword()) {
            return $this->redirectToPasswordChange();
        }

        $this->ensureManagedByKelurahan($request, $rtUser);

        $rtUserName = $rtUser->name;
        $rtUser->delete();

        return redirect()
            ->route('rt-users.index')
            ->with('success', "Pengguna RT {$rtUserName} berhasil dihapus.");
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(?User $rtUser = null): array
    {
        $emailRule = $rtUser
            ? Rule::unique('users', 'email')->ignore($rtUser->id)
            : 'unique:users,email';

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', $emailRule],
            'password' => [$rtUser ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    private function ensureManagedByKelurahan(Request $request, User $rtUser): void
    {
        abort_unless(
            $rtUser->isRt() && $rtUser->kelurahan_user_id === $request->user()->id,
            403,
            'Akun RT ini bukan bagian dari wilayah kelurahan Anda.'
        );
    }

    private function redirectToPasswordChange(): RedirectResponse
    {
        return redirect()
            ->route('profile.edit')
            ->with('warning', 'Anda wajib mengganti kata sandi default terlebih dahulu sebelum dapat mengelola pengguna RT.');
    }
}
