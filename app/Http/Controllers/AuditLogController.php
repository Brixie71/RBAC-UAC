<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Throwable;

class AuditLogController extends Controller
{
    /**
     * Rows per page offered by the audit log.
     *
     * @var array<int, int>
     */
    private const PER_PAGE_OPTIONS = [20, 40, 60];

    /**
     * Columns the audit log can sort by.
     *
     * @var array<int, string>
     */
    private const SORT_COLUMNS = ['created_at', 'actor', 'action'];

    /**
     * Timezone used for the audit log date boundary filters.
     */
    private const DISPLAY_TIMEZONE = 'Asia/Manila';

    public function index(Request $request): View
    {
        $requestedSearch = $request->query('search');
        $search = is_string($requestedSearch) ? $requestedSearch : null;

        $dateFrom = $this->parseFilterDateTime($request->query('date_from'));
        $dateTo = $this->parseFilterDateTime($request->query('date_to'), endOfDayWhenDateOnly: true);

        $requestedSort = $request->query('sort');
        $sort = in_array($requestedSort, self::SORT_COLUMNS, true)
            ? $requestedSort
            : null;

        $requestedDirection = $request->query('direction');
        $direction = in_array($requestedDirection, ['asc', 'desc'], true)
            ? $requestedDirection
            : null;

        $requestedPerPage = (int) $request->query('per_page', self::PER_PAGE_OPTIONS[0]);
        $perPage = in_array($requestedPerPage, self::PER_PAGE_OPTIONS, true)
            ? $requestedPerPage
            : self::PER_PAGE_OPTIONS[0];

        $actorOptions = User::query()
            ->whereIn('id', AuditLog::query()->select('user_id')->whereNotNull('user_id'))
            ->orderBy('name')
            ->get();

        $requestedActor = $request->query('actor');
        $actor = null;

        if (is_string($requestedActor) && $requestedActor !== '') {
            $actorOption = $actorOptions->first(
                static fn (User $option): bool => (string) $option->getKey() === $requestedActor
            );

            $actor = $actorOption?->getKey();
        }

        $actionOptions = AuditLog::query()
            ->distinct()
            ->orderBy('action')
            ->pluck('action');

        $requestedAction = $request->query('action');
        $action = null;

        if (is_string($requestedAction) && $requestedAction !== '') {
            $actionOption = $actionOptions->first(
                static fn (string $option): bool => $option === $requestedAction
            );

            $action = $actionOption;
        }

        $logsQuery = AuditLog::query()
            ->with('actor');

        if ($sort === 'actor' && $direction !== null) {
            $actorName = User::query()
                ->select('users.name')
                ->whereColumn('users.id', 'audit_logs.user_id')
                ->limit(1);

            $logsQuery->orderBy($actorName, $direction)->orderBy('audit_logs.id');
        } elseif (($sort === 'created_at' || $sort === 'action') && $direction !== null) {
            $logsQuery->orderBy('audit_logs.'.$sort, $direction)->orderBy('audit_logs.id');
        } else {
            $logsQuery->latest('audit_logs.id');
        }

        $logs = $logsQuery
            ->when($search !== null && $search !== '', function (Builder $query) use ($search): void {
                $term = '%'.mb_strtolower($search).'%';

                $query->where(function (Builder $query) use ($term): void {
                    $query
                        ->whereRaw('LOWER(audit_logs.action) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(audit_logs.description) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(audit_logs.subject_type) LIKE ?', [$term])
                        ->orWhereHas(
                            'actor',
                            fn (Builder $actorQuery) => $actorQuery->whereRaw('LOWER(users.name) LIKE ?', [$term])
                        );
                });
            })
            ->when(
                $actor !== null,
                fn (Builder $query) => $query->where('audit_logs.user_id', $actor)
            )
            ->when(
                $action !== null,
                fn (Builder $query) => $query->where('audit_logs.action', $action)
            )
            ->when(
                $dateFrom !== null,
                fn (Builder $query) => $query->where(
                    'audit_logs.created_at',
                    '>=',
                    $dateFrom->copy()->utc(),
                )
            )
            ->when(
                $dateTo !== null,
                fn (Builder $query) => $query->where(
                    'audit_logs.created_at',
                    '<=',
                    $dateTo->copy()->utc(),
                )
            )
            ->paginate($perPage)
            ->withQueryString();

        return view('audit-logs.index', [
            'logs' => $logs,
            'search' => $search,
            'actor' => $actor,
            'actorOptions' => $actorOptions,
            'action' => $action,
            'actionOptions' => $actionOptions,
            'dateFrom' => $dateFrom?->format('Y-m-d H:i'),
            'dateTo' => $dateTo?->format('Y-m-d H:i'),
            'sort' => $sort,
            'direction' => $direction,
            'perPage' => $perPage,
            'perPageOptions' => self::PER_PAGE_OPTIONS,
        ]);
    }

    private function parseFilterDateTime(mixed $value, bool $endOfDayWhenDateOnly = false): ?Carbon
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        $value = trim($value);
        $hasTime = str_contains($value, ':');
        $format = $hasTime ? '!Y-m-d H:i' : '!Y-m-d';
        $expectedFormat = $hasTime ? 'Y-m-d H:i' : 'Y-m-d';

        try {
            $date = Carbon::createFromFormat($format, $value, self::DISPLAY_TIMEZONE);
        } catch (Throwable) {
            return null;
        }

        if ($date === false || $date->format($expectedFormat) !== $value) {
            return null;
        }

        if (! $hasTime && $endOfDayWhenDateOnly) {
            $date->endOfDay();
        }

        return $date;
    }
}
