<?php

namespace App\Modules\Settings\Http;

use App\Models\User;
use App\Modules\Core\Data\Ledger;
use App\Modules\Core\Data\Store;
use App\Modules\Core\Http\Input;
use App\Modules\Core\Http\Reply;
use App\Modules\Core\Support\BranchContext;
use App\Modules\Core\Support\Table;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SettingsController
{
    public const ACTIONS = [
        'login' => ['Login', 'neutral'], 'gagal_login' => ['Login gagal', 'danger'], 'tolak_akses' => ['Akses ditolak', 'danger'], 'ubah_harga_beli' => ['Harga beli', 'warning'],
        'ubah_harga_jual' => ['Harga jual', 'warning'], 'pembayaran' => ['Pembayaran', 'success'], 'nonaktifkan_pengguna' => ['Pengguna', 'info'],
        'margin_rendah' => ['Margin di bawah target', 'warning'], 'opname_diajukan' => ['Opname diajukan', 'info'], 'opname_disetujui' => ['Opname disetujui', 'success'],
        'opname_ditolak' => ['Opname ditolak', 'danger'],
    ];

    public function index()
    {
        return view('settings.index', ['s' => config('retailops')]);
    }

    public function users()
    {
        $table = Table::make(Store::data()->users, 'pengguna')
            ->columns([['Nama', 'name', 'sort' => true], ['Email', 'email', 'class' => 'max-lg:hidden'], ['Peran', 'role', 'sort' => true, 'export' => fn ($u) => User::ROLES[$u->role]], BranchContext::multi() ? ['Cabang', 'branch.name', 'class' => 'max-lg:hidden'] : null, ['Login terakhir', 'last_login_at', 'sort' => true], ['Status', null], ['']])
            ->search('name', 'email')->filter('peran', 'Peran', User::ROLES, 'role')->filter('aktif', 'Status', ['1' => 'Aktif', '0' => 'Nonaktif'], fn ($r, $v) => $r->is_active === ($v === '1'))
            ->sortBy('name')->build();

        return view('settings.users', ['table' => $table, 'owners' => collect(Store::data()->users)->where('role', 'owner')->where('is_active', true)->count()]);
    }

    public function userForm(?int $id = null)
    {
        return view('settings.user-form', [
            'u' => $id ? (Store::data()->users[$id] ?? abort(404)) : null, 'roles' => User::ROLES,
            'branches' => collect(Store::data()->branches)->pluck('name', 'id')->all(), 'employees' => collect(Store::data()->employees)->pluck('name', 'id')->all(),
        ]);
    }

    public function audits()
    {
        $table = Table::make(Store::data()->audits, 'jejak-audit')
            ->columns([['Waktu', 'created_at', 'sort' => true], ['Pengguna', 'user_name', 'sort' => true], ['Aksi', 'action'], ['Objek', 'subject'], ['Perubahan', null], ['Alamat IP', 'ip_address', 'class' => 'max-lg:hidden']])
            ->search('user_name', 'subject', 'ip_address')->filter('aksi', 'Aksi', array_map(fn ($a) => $a[0], self::ACTIONS), 'action')
            ->dates('created_at')->sortBy('created_at', 'desc')->build();

        return view('settings.audits', ['table' => $table, 'actions' => self::ACTIONS]);
    }

    public function save()
    {
        $format = ['required', 'string', 'max:40', 'regex:/\{nomor\}/'];
        $in = Input::validate([
            'name' => ['required', 'string', 'max:255'], 'address' => ['required', 'string', 'max:500'], 'phone' => ['required', 'string', 'max:50'], 'email' => ['required', 'email', 'max:255'], 'tax_id' => ['nullable', 'string', 'max:50'],
            'logo' => ['nullable', 'file', 'max:1024', 'mimetypes:image/png,image/svg+xml'], 'format_invoice' => $format, 'format_purchase' => $format, 'format_delivery' => $format,
            'commission_rate' => ['required', 'numeric', 'min:0', 'max:100'], 'target_margin' => ['required', 'numeric', 'min:0', 'max:95'], 'default_term' => ['required', 'integer', 'min:0', 'max:365'],
        ]);
        $values = [
            'company.name' => $in['name'], 'company.address' => $in['address'], 'company.phone' => $in['phone'], 'company.email' => $in['email'], 'company.tax_id' => $in['tax_id'] ?? null,
            'documents.invoice' => $in['format_invoice'], 'documents.purchase' => $in['format_purchase'], 'documents.delivery' => $in['format_delivery'],
            'commission_rate' => $in['commission_rate'], 'target_margin' => $in['target_margin'], 'default_term' => $in['default_term'],
        ];
        if ($file = request()->file('logo')) {
            // Disimpan sebagai data URI dan selalu dirender lewat <img>, jadi skrip di dalam SVG tidak pernah berjalan
            $values['company.logo'] = 'data:'.$file->getMimeType().';base64,'.base64_encode($file->getContent());
        }
        Store::write(function () use ($values) {
            foreach ($values as $key => $value) {
                DB::table('settings')->updateOrInsert(['key' => $key, 'branch_id' => null], fn ($exists) => ['value' => $value, 'group' => explode('.', $key)[0], 'updated_at' => now()] + ($exists ? [] : ['created_at' => now()]));
            }
        });

        return Reply::ok('Pengaturan tersimpan.');
    }

    /** Ganti seluruh isi dengan data contoh 12 bulan terakhir. Tidak tersedia di produksi. */
    public function resetDemo()
    {
        abort_if(app()->isProduction(), 404);
        set_time_limit(120);
        app(DatabaseSeeder::class)->run();

        return Reply::ok('Data contoh dimuat ulang.', route('dashboard'));
    }

    public function saveUser(?int $id = null)
    {
        $user = $id ? User::findOrFail($id) : new User(['is_active' => true, 'must_change_password' => true]);
        request()->merge(['email' => mb_strtolower(trim((string) request('email')))]);
        $in = Input::validate([
            'name' => ['required', 'string', 'max:255'], 'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($id)], 'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'branch_id' => ['nullable', 'required_unless:role,owner', 'exists:branches,id'], 'employee_id' => ['nullable', 'required_if:role,sales', 'exists:employees,id'], 'password' => $id ? ['prohibited'] : ['required', 'string', 'min:8'],
        ]);
        if ($user->role === 'owner' && $in['role'] !== 'owner' && $this->lastOwner($user)) {
            Ledger::fail('Harus ada minimal satu owner aktif.', 'role');
        }
        $employee = $in['employee_id'] ?? null;
        if ($employee && DB::table('employees')->where('id', $employee)->whereNotNull('user_id')->where('user_id', '!=', $id ?? 0)->exists()) {
            Ledger::fail('Karyawan ini sudah ditautkan ke akun lain.', 'employee_id');
        }
        unset($in['employee_id']);
        $in['branch_id'] = $in['role'] === 'owner' ? null : $in['branch_id'];
        Store::write(function () use ($user, $in, $employee) {
            $user->fill($in)->save();
            DB::table('employees')->where('user_id', $user->id)->update(['user_id' => null]);
            if ($employee) {
                Ledger::update('employees', (int) $employee, ['user_id' => $user->id]);
            }
        });

        return Reply::ok("Pengguna $user->name tersimpan.");
    }

    private function lastOwner(User $user): bool
    {
        return User::where('role', 'owner')->where('is_active', true)->where('id', '!=', $user->id)->doesntExist();
    }

    public function passwordForm(int $id)
    {
        return view('settings.password-form', ['u' => Store::data()->users[$id] ?? abort(404)]);
    }

    public function resetPassword(int $id)
    {
        $user = User::findOrFail($id);
        $in = Input::validate(['password' => ['required', 'string', 'min:8']]);
        $user->update(['password' => $in['password'], 'must_change_password' => $user->id !== auth()->id()]);
        Store::flush();

        return Reply::ok("Password $user->name diganti.");
    }

    public function toggleUser(int $id)
    {
        $user = User::findOrFail($id);
        if ($user->id === auth()->id() || ($user->is_active && $user->role === 'owner' && $this->lastOwner($user))) {
            Ledger::fail('Akun ini tidak bisa dinonaktifkan.');
        }
        $user->update(['is_active' => ! $user->is_active]);
        $label = fn (bool $active) => $active ? 'Aktif' : 'Nonaktif';
        Ledger::audit('nonaktifkan_pengguna', 'user', $user->id, $user->email, $label(! $user->is_active), $label($user->is_active));
        Store::flush();

        return Reply::ok("$user->name ".($user->is_active ? 'diaktifkan.' : 'dinonaktifkan.'));
    }
}
