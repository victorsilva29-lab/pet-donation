<?php

namespace App\Http\Controllers;

use App\Models\Adoption;
use App\Models\AuditLog;
use App\Models\Pet;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(auth()->user()?->role === 'admin', 403);
        $filters = $request->validate(['meses' => 'nullable|integer|in:3,6,12']);
        $chartMonths = (int) ($filters['meses'] ?? 6);
        $localNow = CarbonImmutable::now(Adoption::DISPLAY_TIMEZONE);
        $monthStart = $localNow->startOfMonth()->utc();
        $chartStart = $localNow->startOfMonth()->subMonths($chartMonths - 1);
        $monthNames = ['Jan', 'Fev', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Out', 'Nov', 'Dez'];
        $chartData = [];
        for ($index = 0; $index < $chartMonths; $index++) {
            $month = $chartStart->addMonths($index);
            $chartData[] = ['key' => $month->format('Y-m'), 'label' => $monthNames[$month->month - 1], 'year' => $month->year, 'count' => 0];
        }

        $totalPets = $availablePets = $pendingAdoptions = $totalUsers = $pendingCount = $dueSoonCount = $expiredCount = 0;
        $newPetsThisMonth = $newUsersThisMonth = 0;
        $statusCounts = ['available' => 0, 'reserved' => 0, 'adopted' => 0, 'unavailable' => 0];
        $dueSoon = collect();
        $latestActivities = collect();
        try {
            $petCounts = Pet::whereNull('archived_at')->select('status')->selectRaw('COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
            $totalPets = (int) $petCounts->sum();
            foreach ($statusCounts as $status => $count) {
                $statusCounts[$status] = (int) ($petCounts[$status] ?? 0);
            }
            $availablePets = $statusCounts['available'];
            $pendingAdoptions = Adoption::whereIn('status', Adoption::ACTIVE_STATUSES)->count();
            $totalUsers = User::where('role', 'user')->count();
            $pendingCount = Adoption::where('status', 'pending')->count();
            $dueQuery = Adoption::where('status', 'reserved')->where('reservation_expires_at', '>', now())->where('reservation_expires_at', '<=', now()->addDays(2));
            $dueSoonCount = (clone $dueQuery)->count();
            $dueSoon = $dueQuery->with(['pet', 'user'])->orderBy('reservation_expires_at')->take(5)->get();
            $expiredCount = Adoption::where('status', 'expired')->count();
            $newPetsThisMonth = Pet::whereNull('archived_at')->whereBetween('created_at', [$monthStart, $localNow->utc()])->count();
            $newUsersThisMonth = User::where('role', 'user')->whereBetween('created_at', [$monthStart, $localNow->utc()])->count();
            $latestActivities = AuditLog::latest('id')->limit(4)->get();

            $completedByMonth = Adoption::where('status', 'approved')
                ->selectRaw('COALESCE(delivered_at, finalized_at, updated_at) as completed_at')
                ->whereRaw('COALESCE(delivered_at, finalized_at, updated_at) BETWEEN ? AND ?', [$chartStart->utc()->toDateTimeString(), $localNow->utc()->toDateTimeString()])
                ->toBase()->get()
                ->countBy(fn (object $adoption): string => CarbonImmutable::parse($adoption->completed_at, 'UTC')->timezone(Adoption::DISPLAY_TIMEZONE)->format('Y-m'));
            foreach ($chartData as &$month) {
                $month['count'] = (int) ($completedByMonth[$month['key']] ?? 0);
            }
            unset($month);
        } catch (\PDOException $e) {
            report($e);
        }

        $chartTotal = array_sum(array_column($chartData, 'count'));
        $chartMaximum = max(10, (int) (ceil(max(array_column($chartData, 'count')) / 5) * 5));

        return view('admin.dashboard', compact(
            'totalPets', 'availablePets', 'pendingAdoptions', 'totalUsers', 'pendingCount', 'dueSoonCount',
            'expiredCount', 'dueSoon', 'statusCounts', 'newPetsThisMonth', 'newUsersThisMonth',
            'latestActivities', 'chartData', 'chartMonths', 'chartTotal', 'chartMaximum',
        ));
    }
}
