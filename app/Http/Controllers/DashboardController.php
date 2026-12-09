<?php

namespace App\Http\Controllers;

use App\Models\Borrowing;
use App\Models\BorrowingDetail;
use App\Models\DailyWage;
use App\Models\Employee;
use App\Models\Event;
use App\Models\InventoryItem;
use App\Models\ReturnDetail;
use App\Models\Sale;
use App\Models\SaleDetail;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Render the role-specific dashboard view.
     */
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = Auth::user();
        $period = (string) $request->query('period', $user->isAdmin() ? 'month' : '30');

        return match ($user->role) {
            'owner' => $this->ownerDashboard($user, $period),
            'admin' => $this->adminDashboard($user, $period),
            default => $this->karyawanDashboard($user),
        };
    }

    /**
     * Prepare business summary data for the Owner dashboard.
     */
    protected function ownerDashboard(User $user, string $period): View
    {
        $totalRevenue = (float) Sale::sum('total_revenue');
        $totalItemsSold = (int) SaleDetail::sum('quantity');
        $totalEvents = Event::count();
        $completedEventsCount = Event::where('status', 'selesai')->count();
        $ongoingEventsCount = Event::whereIn('status', ['berlangsung', 'terjadwal', 'aktif'])->count();
        $totalInventoryStock = (int) InventoryItem::sum('stock');
        $lowStockCount = InventoryItem::where('stock', '<=', 5)->count();

        $activeEmployeesCount = Employee::where('status', 'aktif')->count();
        $totalWagesPaid = (float) DailyWage::sum('wage_amount');
        $paidEmployeesCount = DailyWage::distinct('employee_id')->count('employee_id');
        $unpaidWagesTotal = (float) DailyWage::where('payment_status', DailyWage::STATUS_UNPAID)->sum('wage_amount');
        $unpaidEmployeesCount = DailyWage::where('payment_status', DailyWage::STATUS_UNPAID)
            ->distinct('employee_id')
            ->count('employee_id');

        $activeBorrowingsCount = Borrowing::where('status', 'dipinjam')->count();
        $borrowedUnitsCount = (int) BorrowingDetail::whereHas('borrowing', function ($query): void {
            $query->where('status', 'dipinjam');
        })->sum('quantity_borrowed');
        $borrowedEventsCount = Borrowing::where('status', 'dipinjam')->distinct('event_id')->count('event_id');
        $damagedOrLostCount = ReturnDetail::whereIn('return_condition', ['rusak', 'hilang'])->count();

        $recentEvents = Event::withCount('employees')
            ->orderByDesc('event_date')
            ->limit(4)
            ->get();

        $salesChart = $this->buildSalesChartSeries($period);

        return view('dashboard.owner', compact(
            'user',
            'period',
            'totalRevenue',
            'totalItemsSold',
            'totalEvents',
            'completedEventsCount',
            'ongoingEventsCount',
            'totalInventoryStock',
            'lowStockCount',
            'activeEmployeesCount',
            'totalWagesPaid',
            'paidEmployeesCount',
            'unpaidWagesTotal',
            'unpaidEmployeesCount',
            'activeBorrowingsCount',
            'borrowedUnitsCount',
            'borrowedEventsCount',
            'damagedOrLostCount',
            'recentEvents',
            'salesChart',
        ));
    }

    /**
     * Prepare system-wide summary data for the Admin dashboard.
     */
    protected function adminDashboard(User $user, string $period): View
    {
        $totalEvents = Event::count();
        $activeEventsCount = Event::whereIn('status', ['berlangsung', 'terjadwal', 'aktif'])->count();
        $totalRevenue = (float) Sale::sum('total_revenue');
        $totalEmployees = Employee::count();
        $activeEmployeesCount = Employee::where('status', 'aktif')->count();
        $inactiveEmployeesCount = Employee::where('status', 'nonaktif')->count();

        $totalInventoryItems = InventoryItem::count();
        $totalInventoryUnits = (int) InventoryItem::sum('stock');
        $totalWagesPaid = (float) DailyWage::sum('wage_amount');

        $borrowedCount = Borrowing::where('status', 'dipinjam')->count();
        $returnedCount = Borrowing::where('status', 'dikembalikan')->count();
        $problemBorrowingsCount = Borrowing::where('status', 'bermasalah')->count();

        $totalUsers = User::count();
        $activeUsersCount = User::where('is_active', true)->count();

        $salesChart = $this->buildSalesChartSeries($period);

        return view('dashboard.admin', compact(
            'user',
            'period',
            'totalEvents',
            'activeEventsCount',
            'totalRevenue',
            'totalEmployees',
            'activeEmployeesCount',
            'inactiveEmployeesCount',
            'totalInventoryItems',
            'totalInventoryUnits',
            'totalWagesPaid',
            'borrowedCount',
            'returnedCount',
            'problemBorrowingsCount',
            'totalUsers',
            'activeUsersCount',
            'salesChart',
        ));
    }

    /**
     * Prepare assigned events and personal wage summary for the Karyawan dashboard.
     */
    protected function karyawanDashboard(User $user): View
    {
        $employee = $user->employee;

        if ($employee) {
            $assignedEvents = $employee->events()
                ->orderBy('event_date')
                ->get();
            $primaryEvent = $assignedEvents->first();
            $totalWage = $employee->getTotalWage();
            $recentWages = $employee->dailyWages()
                ->orderByDesc('work_date')
                ->limit(5)
                ->get();

            $todaySalesQuery = $employee->sales()->whereDate('sale_date', today());
            $todaySalesRevenue = (float) (clone $todaySalesQuery)->sum('total_revenue');
            $todaySalesCount = (clone $todaySalesQuery)->count();
            $todayPortionsSold = (int) SaleDetail::whereHas('sale', function ($query) use ($employee): void {
                $query->where('employee_id', $employee->id)
                    ->whereDate('sale_date', today());
            })->sum('quantity');

            $latestBorrowing = $employee->borrowings()
                ->with(['event', 'borrowingDetails.inventoryItem'])
                ->orderByDesc('borrowing_date')
                ->first();
            $returnedBorrowingsCount = $employee->borrowings()->where('status', 'dikembalikan')->count();
            $problemReturnsCount = $employee->borrowings()->where('status', 'bermasalah')->count();
        } else {
            $assignedEvents = collect();
            $primaryEvent = null;
            $totalWage = 0.0;
            $recentWages = collect();
            $todaySalesRevenue = 0.0;
            $todaySalesCount = 0;
            $todayPortionsSold = 0;
            $latestBorrowing = null;
            $returnedBorrowingsCount = 0;
            $problemReturnsCount = 0;
        }

        return view('dashboard.karyawan', compact(
            'user',
            'employee',
            'assignedEvents',
            'primaryEvent',
            'totalWage',
            'recentWages',
            'todaySalesRevenue',
            'todaySalesCount',
            'todayPortionsSold',
            'latestBorrowing',
            'returnedBorrowingsCount',
            'problemReturnsCount',
        ));
    }

    /**
     * Build daily sales chart bars for the requested period.
     *
     * @return array{labels: array<int, string>, values: array<int, float>, has_data: bool, max_value: float}
     */
    protected function buildSalesChartSeries(string $period): array
    {
        $startDate = match ($period) {
            '7' => now()->subDays(6)->startOfDay(),
            'month' => now()->startOfMonth()->startOfDay(),
            default => now()->subDays(29)->startOfDay(),
        };

        /** @var Collection<string, float> $grouped */
        $grouped = Sale::where('sale_date', '>=', $startDate)
            ->orderBy('sale_date')
            ->get()
            ->groupBy(fn (Sale $sale): string => $sale->sale_date->format('Y-m-d'))
            ->map(fn (Collection $items): float => (float) $items->sum('total_revenue'));

        $daysCount = $period === '7' ? 7 : min(10, max(5, (int) $startDate->diffInDays(now()) + 1));
        $labels = [];
        $values = [];

        if ($grouped->isNotEmpty()) {
            foreach ($grouped->take(-10) as $date => $amount) {
                $labels[] = date('d M', strtotime($date));
                $values[] = $amount;
            }
        } else {
            for ($i = $daysCount - 1; $i >= 0; $i--) {
                $labels[] = now()->subDays($i)->format('d M');
                $values[] = 0.0;
            }
        }

        $maxValue = max($values ?: [0.0]);

        return [
            'labels' => $labels,
            'values' => $values,
            'has_data' => $grouped->isNotEmpty(),
            'max_value' => $maxValue > 0 ? $maxValue : 1.0,
        ];
    }
}
