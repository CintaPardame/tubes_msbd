<?php

namespace App\Http\Controllers;

use App\Models\Origin;
use App\Models\SupplyBatch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Throwable;

class SupplyBatchController extends Controller
{
    public function index()
    {
        abort_unless(in_array(Auth::user()?->role, ['petani', 'admin'], true), 403);

        $origins = Origin::orderBy('name')->get();

        $query = SupplyBatch::with('origin')->latest();
        if (Auth::user()?->role === 'petani') {
            $query->where('user_id', Auth::id());
        }
        $supplyBatches = $query->get();

        return view('petani.pasokan-panen', compact(
            'origins',
            'supplyBatches'
        ));
    }

    public function store(Request $request)
    {
        abort_unless(in_array(Auth::user()?->role, ['petani', 'admin'], true), 403);

        $validated = $request->validate([
            'origin_id' => 'required|exists:origins,id',
            'variety' => 'required|string|max:255',
            'process_method' => 'required|in:Washed,Honey,Natural',
            'harvest_date' => 'required|date|before_or_equal:today',
            'quantity_kg' => 'required|numeric|min:0.01|max:99999999.99',
        ]);

        DB::beginTransaction();
        try {
            DB::statement("SELECT set_config('app.current_user_id', ?, true)", [(string) Auth::id()]);

            SupplyBatch::create([
                'user_id' => Auth::id(),
                'origin_id' => $validated['origin_id'],
                'variety' => $validated['variety'],
                'process_method' => $validated['process_method'],
                'harvest_date' => $validated['harvest_date'],
                'quantity_kg' => $validated['quantity_kg'],
                'status' => 'tersedia',
            ]);

            DB::commit();

            return redirect()
                ->route('petani.pasokan-panen')
                ->with('success', 'Pasokan panen berhasil dicatat ke database.');
        } catch (Throwable $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menyimpan pasokan panen: ' . $e->getMessage())->withInput();
        }
    }
}
