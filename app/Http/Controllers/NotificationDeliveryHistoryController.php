<?php

namespace App\Http\Controllers;

use App\Models\NotificationDelivery;
use App\Models\NotificationDeliveryRetry;
use App\Services\Authorization\Allow;
use App\Services\Authorization\PermissionResolver;
use App\Services\Notifications\NotificationDeliveryRetryService;
use App\Services\Notifications\NotificationRetryException;
use App\Services\Notifications\SecurityNotificationRetryService;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Throwable;

/**
 * Administrative email delivery history and manual retry workflow.
 *
 * Original delivery records are immutable; the effective status derives from
 * the latest retry attempt. Only failures with a reconstructible resend path
 * can be retried.
 */
class NotificationDeliveryHistoryController extends Controller
{
    private const PAGE_SIZE = 20;

    private const DISPLAY_TIMEZONE = 'Asia/Manila';

    /**
     * Rows per page offered by the delivery history.
     *
     * @var array<int, int>
     */
    private const PER_PAGE_OPTIONS = [20, 40, 60];

    /**
     * Notification types with a resend path.
     */
    private const RETRYABLE_TYPES = [
        ...SecurityNotificationRetryService::RETRYABLE_TYPES,
    ];

    public function __construct(
        private readonly NotificationDeliveryRetryService $retryService,
        private readonly SecurityNotificationRetryService $securityRetryService,
        private readonly PermissionResolver $permissions,
    ) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:delivered,failed,suppressed'],
            'type' => ['nullable', 'string', 'max:100'],
        ]);

        $dateFrom = $this->parseFilterDateTime($request->query('date_from'));
        $dateTo = $this->parseFilterDateTime($request->query('date_to'), endOfDayWhenDateOnly: true);

        $requestedPerPage = (int) $request->query('per_page', self::PAGE_SIZE);
        $perPage = in_array($requestedPerPage, self::PER_PAGE_OPTIONS, true)
            ? $requestedPerPage
            : self::PAGE_SIZE;

        $deliveries = $this->filteredQuery($filters, $dateFrom, $dateTo)
            ->with(['retries', 'user'])
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $types = NotificationDelivery::query()
            ->distinct()
            ->orderBy('notification_type')
            ->pluck('notification_type');

        $retryableIds = $deliveries->getCollection()
            ->filter(fn (NotificationDelivery $delivery): bool => in_array(
                $delivery->notification_type,
                self::RETRYABLE_TYPES,
                true,
            ))
            ->pluck('id');

        return view('notifications.deliveries', [
            'deliveries' => $deliveries,
            'types' => $types,
            'filters' => $filters,
            'dateFrom' => $dateFrom?->format('Y-m-d H:i'),
            'dateTo' => $dateTo?->format('Y-m-d H:i'),
            'hasFilters' => collect($filters)->some(fn ($value): bool => $value !== null && $value !== '')
                || $dateFrom !== null
                || $dateTo !== null
                || $perPage !== self::PAGE_SIZE,
            'perPage' => $perPage,
            'perPageOptions' => self::PER_PAGE_OPTIONS,
            'retryableTypes' => self::RETRYABLE_TYPES,
            'maxRetries' => NotificationDeliveryRetryService::MAX_MANUAL_RETRIES,
            'retryableIds' => $retryableIds,
            'canRetry' => $this->permissions->allows(
                $request->user(),
                'Notifications.php',
                Allow::ADMIN,
            ),
            'canViewSent' => true,
        ]);
    }

    public function retry(Request $request, NotificationDelivery $delivery): RedirectResponse
    {
        $attemptDelivery = $this->retryClosureFor($delivery);

        if ($attemptDelivery === null) {
            return back()->withErrors([
                'retry' => 'This delivery has no resend path. Request a fresh notification through its normal workflow.',
            ]);
        }

        try {
            $attempt = $this->retryService->retry(
                $request->user(),
                $delivery,
                $attemptDelivery,
            );
        } catch (NotificationRetryException $exception) {
            if ($exception->getMessage() === NotificationRetryException::unauthorized()->getMessage()) {
                abort(403, $exception->getMessage());
            }

            if ($exception->getMessage() === NotificationRetryException::deliveryNotFound()->getMessage()) {
                abort(404, $exception->getMessage());
            }

            return back()->withErrors(['retry' => $exception->getMessage()]);
        }

        $outcome = $attempt->status === NotificationDeliveryRetry::STATUS_DELIVERED
            ? 'delivered'
            : 'failed';

        return back()->with('status', sprintf(
            'Retry attempt %d completed: %s.',
            $attempt->attempt_number,
            $outcome,
        ));
    }

    private function retryClosureFor(NotificationDelivery $delivery): ?Closure
    {
        if (! in_array($delivery->notification_type, self::RETRYABLE_TYPES, true)) {
            return null;
        }

        return $this->securityRetryService->retryClosure($delivery);
    }

    /**
     * @param  array{search: string|null, status: string|null, type: string|null}  $filters
     */
    private function filteredQuery(array $filters, ?Carbon $dateFrom = null, ?Carbon $dateTo = null): Builder
    {
        $query = NotificationDelivery::query();

        $query->when($filters['search'] ?? null, fn (Builder $q, string $search) => $q->where(
            'recipient_email',
            'like',
            '%'.$search.'%',
        ));

        $query->when($filters['status'] ?? null, fn (Builder $q, string $status) => $q->where('status', $status));

        $query->when($filters['type'] ?? null, fn (Builder $q, string $type) => $q->where('notification_type', $type));

        $query->when(
            $dateFrom !== null,
            fn (Builder $q) => $q->where('created_at', '>=', $dateFrom->copy()->utc()),
        );

        $query->when(
            $dateTo !== null,
            fn (Builder $q) => $q->where('created_at', '<=', $dateTo->copy()->utc()),
        );

        return $query;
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
