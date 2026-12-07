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
        $filters = $request->validate([
            'meses' => 'nullable|integer|in:3,6,12',
            'data_inicio' => 'nullable|date_format:Y-m-d',
            'data_fim' => 'nullable|date_format:Y-m-d'.($request->filled('data_inicio') ? '|after_or_equal:data_inicio' : ''),
        ], [
            'data_inicio.date_format' => 'Informe uma data inicial válida.',
            'data_fim.date_format' => 'Informe uma data final válida.',
            'data_fim.after_or_equal' => 'A data final deve ser igual ou posterior à data inicial.',
        ]);
        $chartMonths = (int) ($filters['meses'] ?? 6);
        $hasCustomPeriod = ! empty($filters['data_inicio']) || ! empty($filters['data_fim']);
        $localNow = CarbonImmutable::now(Adoption::DISPLAY_TIMEZONE);
        $monthStart = $localNow->startOfMonth()->utc();
        $periodStartLocal = ! empty($filters['data_inicio'])
            ? CarbonImmutable::createFromFormat('!Y-m-d', $filters['data_inicio'], Adoption::DISPLAY_TIMEZONE)
            : null;
        $periodEndLocal = ! empty($filters['data_fim'])
            ? CarbonImmutable::createFromFormat('!Y-m-d', $filters['data_fim'], Adoption::DISPLAY_TIMEZONE)->addDay()
            : null;
        $periodStart = $periodStartLocal?->utc();
        $periodEnd = $periodEndLocal?->utc();
        $chartStart = $hasCustomPeriod
            ? ($periodStartLocal?->startOfMonth() ?? $periodEndLocal?->subDay()->startOfMonth() ?? $localNow->startOfMonth())
            : $localNow->startOfMonth()->subMonths($chartMonths - 1);
        if ($hasCustomPeriod && ! $periodStartLocal && $periodEndLocal) {
            try {
                $firstCompletion = Adoption::where('status', 'approved')
                    ->selectRaw('MIN(COALESCE(delivered_at, finalized_at, updated_at)) as first_completed_at')
                    ->value('first_completed_at');
                if ($firstCompletion) {
                    $chartStart = CarbonImmutable::parse($firstCompletion, 'UTC')->timezone(Adoption::DISPLAY_TIMEZONE)->startOfMonth();
                }
            } catch (\PDOException $e) {
                report($e);
            }
        }
        $chartEnd = $hasCustomPeriod
            ? ($periodEndLocal?->subDay()->startOfMonth() ?? $localNow->startOfMonth())
            : $localNow->startOfMonth();
        if ($chartEnd->lessThan($chartStart)) {
            $chartEnd = $chartStart;
        }
        $monthNames = ['Jan', 'Fev', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Out', 'Nov', 'Dez'];
        $chartData = [];
        for ($month = $chartStart; $month->lessThanOrEqualTo($chartEnd); $month = $month->addMonth()) {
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
            $requestQuery = Adoption::whereIn('status', Adoption::ACTIVE_STATUSES);
            $pendingQuery = Adoption::where('status', 'pending');
            if ($hasCustomPeriod) {
                foreach ([$requestQuery, $pendingQuery] as $query) {
                    if ($periodStart) {
                        $query->where('created_at', '>=', $periodStart);
                    }
                    if ($periodEnd) {
                        $query->where('created_at', '<', $periodEnd);
                    } else {
                        $query->where('created_at', '<=', $localNow->utc());
                    }
                }
            }
            $pendingAdoptions = $requestQuery->count();
            $totalUsers = User::where('role', 'user')->count();
            $pendingCount = $pendingQuery->count();
            $dueQuery = Adoption::where('status', 'reserved')->where('reservation_expires_at', '>', now())->where('reservation_expires_at', '<=', now()->addDays(2));
            $dueSoonCount = (clone $dueQuery)->count();
            $dueSoon = $dueQuery->with(['pet', 'user'])->orderBy('reservation_expires_at')->take(5)->get();
            $expiredCount = Adoption::where('status', 'expired')->count();
            $newPetQuery = Pet::whereNull('archived_at');
            $newUserQuery = User::where('role', 'user');
            $newPetQuery = $hasCustomPeriod ? $newPetQuery : $newPetQuery->where('created_at', '>=', $monthStart);
            $newUserQuery = $hasCustomPeriod ? $newUserQuery : $newUserQuery->where('created_at', '>=', $monthStart);
            if ($periodStart) {
                $newPetQuery->where('created_at', '>=', $periodStart);
                $newUserQuery->where('created_at', '>=', $periodStart);
            }
            if ($periodEnd) {
                $newPetQuery->where('created_at', '<', $periodEnd);
                $newUserQuery->where('created_at', '<', $periodEnd);
            } else {
                $newPetQuery->where('created_at', '<=', $localNow->utc());
                $newUserQuery->where('created_at', '<=', $localNow->utc());
            }
            $newPetsThisMonth = $newPetQuery->count();
            $newUsersThisMonth = $newUserQuery->count();
            $latestActivities = AuditLog::latest('id')->limit(4)->get();

            $completedQuery = Adoption::where('status', 'approved')
                ->selectRaw('COALESCE(delivered_at, finalized_at, updated_at) as completed_at')
                ->whereRaw('COALESCE(delivered_at, finalized_at, updated_at) >= ?', [($periodStart ?? $chartStart->startOfMonth()->utc())->toDateTimeString()]);
            if ($periodEnd) {
                $completedQuery->whereRaw('COALESCE(delivered_at, finalized_at, updated_at) < ?', [$periodEnd->toDateTimeString()]);
            } else {
                $completedQuery->whereRaw('COALESCE(delivered_at, finalized_at, updated_at) <= ?', [$localNow->utc()->toDateTimeString()]);
            }
            $completedByMonth = $completedQuery->toBase()->get()
                ->countBy(fn (object $adoption): string => CarbonImmutable::parse($adoption->completed_at, 'UTC')->timezone(Adoption::DISPLAY_TIMEZONE)->format('Y-m'));
            foreach ($chartData as &$month) {
                $month['count'] = (int) ($completedByMonth[$month['key']] ?? 0);
            }
            unset($month);
        } catch (\PDOException $e) {
            report($e);
        }

        $chartTotal = array_sum(array_column($chartData, 'count'));
        $adoptedPets = $hasCustomPeriod ? $chartTotal : $statusCounts['adopted'];
        $chartMaximum = max(10, (int) (ceil(max(array_column($chartData, 'count')) / 5) * 5));

        $chartPeriodLabel = $hasCustomPeriod
            ? trim(($filters['data_inicio'] ?? 'Desde o início').' a '.($filters['data_fim'] ?? 'hoje'))
            : 'Últimos '.$chartMonths.' meses';
        $chartScrollable = count($chartData) > 12;

        return view('admin.dashboard', compact(
            'totalPets', 'availablePets', 'pendingAdoptions', 'totalUsers', 'pendingCount', 'dueSoonCount',
            'expiredCount', 'dueSoon', 'statusCounts', 'newPetsThisMonth', 'newUsersThisMonth',
            'latestActivities', 'chartData', 'chartMonths', 'chartTotal', 'chartMaximum', 'filters',
            'hasCustomPeriod', 'chartPeriodLabel', 'chartScrollable', 'adoptedPets',
        ));
    }
}
