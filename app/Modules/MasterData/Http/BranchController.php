<?php

namespace App\Modules\MasterData\Http;

use App\Modules\Core\Data\Ledger;
use App\Modules\Core\Data\Store;
use App\Modules\Core\Http\Input;
use App\Modules\Core\Http\Reply;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BranchController
{
    public function index()
    {
        $data = Store::data();

        return view('master.branches', [
            'branches' => $data->branches, 'users' => collect($data->users)->where('is_active', true)->countBy('branch_id'), 'employees' => collect($data->employees)->countBy('branch_id'),
        ]);
    }

    public function form(?int $id = null)
    {
        return view('master.branch-form', ['b' => $id ? (Store::data()->branches[$id] ?? abort(404)) : null]);
    }

    public function save(?int $id = null)
    {
        request()->merge(['code' => strtoupper(trim((string) request('code')))]);
        $in = Input::validate(['name' => ['required', 'string', 'max:100'], 'code' => ['required', 'string', 'max:5', 'regex:/^[A-Z0-9]+$/', Rule::unique('branches')->ignore($id)], 'address' => ['required', 'string', 'max:500'], 'phone' => ['required', 'string', 'max:50']]);
        $in['is_active'] = request()->boolean('is_active');
        if ($id && ! $in['is_active'] && DB::table('branches')->where('is_active', true)->where('id', '!=', $id)->doesntExist()) {
            Ledger::fail('Minimal satu cabang harus tetap aktif.', 'is_active');
        }
        Store::write(function () use ($in, $id) {
            if ($id) {
                return Ledger::update('branches', $id, $in);
            }
            $new = Ledger::insert('branches', $in);
            foreach (DB::table('product_variants')->pluck('id') as $variant) {
                Ledger::insert('stocks', ['branch_id' => $new, 'variant_id' => $variant]);
            }
        });

        return Reply::ok("Cabang {$in['name']} tersimpan.");
    }
}
