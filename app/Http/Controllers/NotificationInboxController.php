<?php

namespace App\Http\Controllers;

use App\Models\UserNotification;
use App\Services\Authorization\Allow;
use App\Services\Authorization\PermissionResolver;
use App\Services\Blood\BloodClient;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Throwable;

/**
 * The signed-in recipient's own notification inbox and history.
 *
 * The bell is server-rendered with the page; this controller supplies the
 * delta feed the page polls, the single mark-as-read call, the mark-all-read
 * form target, and the full notification history page. Every action is scoped
 * to the authenticated recipient, never to an id taken from the request body.
 * Sender-owned Delivered copies are excluded from the inbox and unread count
 * but appear in the history page.
 */
class NotificationInboxController extends Controller
{
    private const HISTORY_PAGE_SIZE = 20;

    private const FEED_BATCH_SIZE = 5;

    /**
     * Rows per page offered by the notification history.
     *
     * @var array<int, int>
     */
    private const PER_PAGE_OPTIONS = [20, 40, 60];

    private const DISPLAY_TIMEZONE = 'Asia/Manila';

    public function __construct(
        private readonly PermissionResolver $permissions,
        private readonly BloodClient $blood,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $filters = $request->validate([
            'filter' => ['nullable', 'in:all,unread,starred'],
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:unread,read'],
            'delivery' => ['nullable', 'in:received,delivered'],
            'type' => ['nullable', 'string', 'max:100'],
        ]);
        $filter = $filters['filter'] ?? 'all';
        $search = trim((string) ($filters['q'] ?? ''));
        $status = $filters['status'] ?? null;
        $delivery = $filters['delivery'] ?? null;
        $type = $filters['type'] ?? null;
        $dateFrom = $this->parseFilterDateTime($request->query('date_from'));
        $dateTo = $this->parseFilterDateTime($request->query('date_to'), endOfDayWhenDateOnly: true);

        $requestedPerPage = (int) $request->query('per_page', self::HISTORY_PAGE_SIZE);
        $perPage = in_array($requestedPerPage, self::PER_PAGE_OPTIONS, true)
            ? $requestedPerPage
            : self::HISTORY_PAGE_SIZE;

        $typeOptions = $user->userNotifications()
            ->whereNotNull('type')
            ->where('type', '!=', '')
            ->distinct()
            ->orderBy('type')
            ->pluck('type');

        return view('notifications.index', [
            'notifications' => $user->userNotifications()
                ->with('sender')
                ->when(
                    $filter === 'unread',
                    fn (Builder $query) => $query->received()->unread(),
                )
                ->when(
                    $filter === 'starred',
                    fn (Builder $query) => $query->starred(),
                )
                ->when(
                    $status === 'unread',
                    fn (Builder $query) => $query->unread(),
                )
                ->when(
                    $status === 'read',
                    fn (Builder $query) => $query->read(),
                )
                ->when(
                    $delivery === 'received',
                    fn (Builder $query) => $query->received(),
                )
                ->when(
                    $delivery === 'delivered',
                    fn (Builder $query) => $query->whereColumn('sender_id', 'user_id'),
                )
                ->when($type !== null, fn (Builder $query) => $query->where('type', $type))
                ->when($search !== '', fn (Builder $query) => $query->where(
                    function (Builder $query) use ($search): void {
                        $query->where('title', 'like', '%'.$search.'%')
                            ->orWhere('body', 'like', '%'.$search.'%')
                            ->orWhere('type', 'like', '%'.$search.'%')
                            ->orWhereHas(
                                'sender',
                                fn (Builder $sender) => $sender->where('name', 'like', '%'.$search.'%'),
                            );
                    },
                ))
                ->when(
                    $dateFrom !== null,
                    fn (Builder $query) => $query->where(
                        'created_at',
                        '>=',
                        $dateFrom->copy()->utc(),
                    )
                )
                ->when(
                    $dateTo !== null,
                    fn (Builder $query) => $query->where(
                        'created_at',
                        '<=',
                        $dateTo->copy()->utc(),
                    )
                )
                ->latest('id')
                ->paginate($perPage)
                ->withQueryString(),
            'viewer' => $user,
            'filter' => $filter,
            'search' => $search,
            'status' => $status,
            'delivery' => $delivery,
            'type' => $type,
            'typeOptions' => $typeOptions,
            'dateFrom' => $dateFrom?->format('Y-m-d H:i'),
            'dateTo' => $dateTo?->format('Y-m-d H:i'),
            'perPage' => $perPage,
            'perPageOptions' => self::PER_PAGE_OPTIONS,
            'unreadCount' => $user->userNotifications()->received()->unread()->count(),
            'canViewSent' => $this->permissions->allows($user, 'Notifications.php', Allow::LIST),
        ]);
    }

    public function feed(Request $request): JsonResponse
    {
        $user = $request->user();

        $after = max(0, (int) $request->query('after', 0));

        // Oldest-first so the cursor advances contiguously and a batch larger
        // than FEED_BATCH_SIZE is drained by the next poll instead of skipping
        // the rows that did not fit in this response.
        $batch = $user->userNotifications()
            ->received()
            ->when($after > 0, fn (Builder $query) => $query->where('id', '>', $after))
            ->orderBy('id')
            ->take(self::FEED_BATCH_SIZE)
            ->get();

        $unreadIds = array_map('intval', array_column($this->blood->filter(
            $batch->map(fn (UserNotification $notification): array => [
                'id' => (int) $notification->getKey(),
                'read_at' => $notification->read_at?->toIso8601String(),
            ])->all(),
            '.read_at == null',
        ), 'id'));

        $items = $batch->filter(
            fn (UserNotification $notification): bool => in_array((int) $notification->getKey(), $unreadIds, true),
        )->values();

        return response()->json([
            'unread' => $user->userNotifications()->received()->unread()->count(),
            // Cursor after this batch, never past rows the client has not seen.
            'max_id' => (int) ($batch->max('id') ?? $after),
            'has_more' => $batch->count() >= self::FEED_BATCH_SIZE,
            'items' => $items->map(fn (UserNotification $notification): array => [
                'id' => (int) $notification->getKey(),
                'type' => $notification->type,
                'title' => $notification->title,
                'body' => $notification->body,
                'url' => $notification->url,
                'read_url' => route('notifications.read', $notification),
                'read' => false,
                'created_at' => $notification->created_at?->toIso8601String(),
            ])->all(),
        ]);
    }

    public function read(Request $request, UserNotification $notification): JsonResponse|RedirectResponse
    {
        abort_unless(
            (int) $notification->user_id === (int) $request->user()->getKey(),
            404,
        );

        $notification->markAsRead();

        if ($request->expectsJson()) {
            return response()->json([
                'unread' => $request->user()->userNotifications()->received()->unread()->count(),
            ]);
        }

        return back()->with('status', 'Notification marked as read.');
    }

    public function destroy(Request $request, UserNotification $notification): RedirectResponse
    {
        abort_unless(
            (int) $notification->user_id === (int) $request->user()->getKey(),
            404,
        );

        $notification->delete();

        return back()->with('status', 'Notification deleted.');
    }

    public function star(Request $request, UserNotification $notification): RedirectResponse
    {
        abort_unless(
            (int) $notification->user_id === (int) $request->user()->getKey(),
            404,
        );

        $notification->toggleStar();

        return back()->with(
            'status',
            $notification->isStarred()
                ? 'Notification starred.'
                : 'Notification removed from starred.',
        );
    }

    public function readAll(Request $request): RedirectResponse|JsonResponse
    {
        $request->user()->userNotifications()
            ->received()
            ->unread()
            ->update(['read_at' => now()]);

        if ($request->expectsJson()) {
            return response()->json(['unread' => 0]);
        }

        return back()->with('status', 'All notifications marked as read.');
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
