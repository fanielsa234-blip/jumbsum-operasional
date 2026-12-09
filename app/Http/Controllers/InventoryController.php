<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InventoryController extends Controller
{
    /**
     * Display a paginated list of inventory items with summary KPIs and filters.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $conditionFilter = (string) $request->query('condition', '');

        $totalItemTypes = InventoryItem::count();
        $totalStockUnits = (int) InventoryItem::sum('stock');

        $items = InventoryItem::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('item_name', 'like', '%'.$search.'%')
                        ->orWhere('description', 'like', '%'.$search.'%');
                });
            })
            ->when(array_key_exists($conditionFilter, InventoryItem::CONDITIONS), function ($query) use ($conditionFilter): void {
                $query->where('condition', $conditionFilter);
            })
            ->orderBy('item_name')
            ->paginate(10)
            ->withQueryString();

        return view('inventory.index', compact(
            'items',
            'search',
            'conditionFilter',
            'totalItemTypes',
            'totalStockUnits',
        ));
    }

    /**
     * Show the form for creating a new inventory item.
     */
    public function create(): View
    {
        return view('inventory.create');
    }

    /**
     * Store a newly created inventory item in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateItem($request);

        InventoryItem::create($validated);

        return redirect()
            ->route('inventory.index')
            ->with('success', 'Data barang inventory berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the specified inventory item.
     */
    public function edit(InventoryItem $inventory): View
    {
        return view('inventory.edit', compact('inventory'));
    }

    /**
     * Update the specified inventory item in storage.
     */
    public function update(Request $request, InventoryItem $inventory): RedirectResponse
    {
        $validated = $this->validateItem($request);

        $inventory->update($validated);

        return redirect()
            ->route('inventory.index')
            ->with('success', 'Data barang inventory berhasil diperbarui.');
    }

    /**
     * Show the stock adjustment page (+/- stok) for the specified inventory item.
     */
    public function stockForm(InventoryItem $inventory): View
    {
        return view('inventory.stock', compact('inventory'));
    }

    /**
     * Increase stock for the specified inventory item.
     */
    public function addStock(Request $request, InventoryItem $inventory): RedirectResponse
    {
        return $this->adjustStock($request, $inventory, true);
    }

    /**
     * Decrease stock for the specified inventory item while preventing negative stock.
     */
    public function reduceStock(Request $request, InventoryItem $inventory): RedirectResponse
    {
        return $this->adjustStock($request, $inventory, false);
    }

    /**
     * Remove the specified inventory item from storage when safe.
     */
    public function destroy(InventoryItem $inventory): RedirectResponse
    {
        if ($inventory->borrowingDetails()->exists() || $inventory->returnDetails()->exists()) {
            return redirect()
                ->route('inventory.index')
                ->with('error', 'Data barang tidak dapat dihapus karena sudah tercatat pada riwayat peminjaman atau pengembalian.');
        }

        $inventory->delete();

        return redirect()
            ->route('inventory.index')
            ->with('success', 'Data barang inventory berhasil dihapus.');
    }

    /**
     * Validate inventory item fields according to SRS 6.1 & 6.2 rules.
     *
     * @return array{item_name: string, description: string|null, stock: int, condition: string}
     */
    protected function validateItem(Request $request): array
    {
        $validated = $request->validate(
            [
                'item_name' => ['required', 'string', 'max:50', 'regex:/^[a-zA-Z0-9\s]+$/'],
                'description' => ['nullable', 'string', 'max:255'],
                'stock' => ['required', 'integer', 'min:0'],
                'condition' => ['required', Rule::in(array_keys(InventoryItem::CONDITIONS))],
            ],
            [
                'item_name.required' => 'Nama barang wajib diisi.',
                'item_name.max' => 'Nama barang maksimal 50 karakter.',
                'item_name.regex' => 'Nama barang hanya boleh berisi huruf, angka, dan spasi.',
                'description.max' => 'Deskripsi barang maksimal 255 karakter.',
                'stock.required' => 'Jumlah stok wajib diisi.',
                'stock.integer' => 'Jumlah stok harus berupa bilangan bulat.',
                'stock.min' => 'Jumlah stok minimal 0.',
                'condition.required' => 'Kondisi barang wajib dipilih.',
                'condition.in' => 'Kondisi barang yang dipilih tidak valid.',
            ]
        );

        return [
            'item_name' => trim($validated['item_name']),
            'description' => isset($validated['description']) && trim($validated['description']) !== ''
                ? trim($validated['description'])
                : null,
            'stock' => (int) $validated['stock'],
            'condition' => $validated['condition'],
        ];
    }

    /**
     * Atomically adjust inventory stock upward or downward.
     */
    protected function adjustStock(Request $request, InventoryItem $inventory, bool $isIncrease): RedirectResponse
    {
        $actionLabel = $isIncrease ? 'penambahan' : 'pengurangan';

        $validated = $request->validate(
            [
                'amount' => ['required', 'integer', 'min:1'],
            ],
            [
                'amount.required' => "Jumlah {$actionLabel} stok wajib diisi.",
                'amount.integer' => "Jumlah {$actionLabel} stok harus berupa bilangan bulat.",
                'amount.min' => "Jumlah {$actionLabel} stok minimal 1 unit.",
            ]
        );

        $amount = (int) $validated['amount'];

        DB::transaction(function () use ($inventory, $amount, $isIncrease): void {
            /** @var InventoryItem $lockedItem */
            $lockedItem = InventoryItem::whereKey($inventory->id)->lockForUpdate()->firstOrFail();

            if (! $isIncrease && ($lockedItem->stock - $amount) < 0) {
                throw ValidationException::withMessages([
                    'amount' => "Jumlah pengurangan melebihi stok tersedia ({$lockedItem->stock} unit). Stok tidak boleh negatif.",
                ]);
            }

            $lockedItem->update([
                'stock' => $isIncrease
                    ? $lockedItem->stock + $amount
                    : $lockedItem->stock - $amount,
            ]);
        });

        $successText = $isIncrease
            ? "Stok {$inventory->item_name} berhasil ditambah sebanyak {$amount} unit."
            : "Stok {$inventory->item_name} berhasil dikurangi sebanyak {$amount} unit.";

        return redirect()
            ->route('inventory.index')
            ->with('success', $successText);
    }
}
