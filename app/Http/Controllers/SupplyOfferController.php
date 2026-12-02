<?php

namespace App\Http\Controllers;

use App\Models\Origin;
use App\Models\SupplyOffer;
use App\Services\DatabaseObjectService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Throwable;

class SupplyOfferController extends Controller
{
    public function __construct(
        private readonly DatabaseObjectService $dbService
    ) {}

    public function index()
    {
        abort_unless(in_array(Auth::user()?->role, ['petani', 'admin'], true), 403);

        $origins = Origin::orderBy('name')->get();

        $query = SupplyOffer::with(['origin', 'supply.approver'])->latest();
        if (Auth::user()?->role === 'petani') {
            $query->where('user_id', Auth::id());
        }
        $supplyOffers = $query->get();

        return view('petani.penawaran-pasokan', compact(
            'origins',
            'supplyOffers'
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
            'offered_price_per_kg' => 'nullable|numeric|min:1000|max:99999999',
        ]);

        try {
            $result = $this->dbService->submitSupplyOfferViaProcedure([
                'user_id' => (int) Auth::id(),
                'origin_id' => (int) $validated['origin_id'],
                'variety' => trim($validated['variety']),
                'process_method' => $validated['process_method'],
                'harvest_date' => $validated['harvest_date'],
                'quantity_kg' => (float) $validated['quantity_kg'],
                'offered_price_per_kg' => (float) ($validated['offered_price_per_kg'] ?? 85000),
            ]);

            return redirect()
                ->route('petani.penawaran-pasokan')
                ->with(
                    'success',
                    "Penawaran pasokan #{$result['offer_id']} berhasil diajukan via Stored Procedure sp_submit_supply_offer & diteruskan ke antrean persetujuan Admin (Supply #{$result['supply_id']})."
                );
        } catch (Throwable $e) {
            return back()
                ->with('error', 'Gagal mengajukan penawaran pasokan: ' . $e->getMessage())
                ->withInput();
        }
    }
}
