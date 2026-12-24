<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\TicketService;
use App\Models\Ticket;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class TicketRepository
{
    /**
     * @param  array{service?: string|null, status?: string|null, priority?: string|null, date_from?: string|null, date_to?: string|null, search?: string|null}  $filters
     */
    public function paginateVisibleTo(User $actor, array $filters, int $perPage): LengthAwarePaginator
    {
        return Ticket::query()
            ->visibleTo($actor)
            ->with($this->summaryRelations())
            ->when(
                $filters['service'] ?? null,
                fn (Builder $query, string $service): Builder => $query->where('service', $service),
            )
            ->when(
                $filters['status'] ?? null,
                fn (Builder $query, string $status): Builder => $query->where('status', $status),
            )
            ->when(
                $filters['priority'] ?? null,
                fn (Builder $query, string $priority): Builder => $query->where('priority', $priority),
            )
            ->when(
                $filters['date_from'] ?? null,
                fn (Builder $query, string $dateFrom): Builder => $query->where(
                    'created_at',
                    '>=',
                    CarbonImmutable::parse($dateFrom, config('app.operational_timezone'))->startOfDay()->utc(),
                ),
            )
            ->when(
                $filters['date_to'] ?? null,
                fn (Builder $query, string $dateTo): Builder => $query->where(
                    'created_at',
                    '<',
                    CarbonImmutable::parse($dateTo, config('app.operational_timezone'))->addDay()->startOfDay()->utc(),
                ),
            )
            ->when(
                $filters['status_sla'] ?? null,
                function (Builder $query, string $statusSla): Builder {
                    $now = now();

                    return $query->where(function (Builder $q) use ($statusSla, $now): void {
                        $q->whereNotNull('sla_deadline')->whereNotNull('sla_started_at');

                        if ($statusSla === 'melewati_batas') {
                            $q->where(function (Builder $sub) use ($now): void {
                                $sub->whereNotNull('completed_at')
                                    ->whereColumn('completed_at', '>', 'sla_deadline')
                                    ->orWhere(function (Builder $sub2) use ($now): void {
                                        $sub2->whereNull('completed_at')
                                            ->where('sla_deadline', '<', $now);
                                    });
                            });
                        } elseif ($statusSla === 'tepat_waktu') {
                            $q->where(function (Builder $sub) use ($now): void {
                                $sub->whereNotNull('completed_at')
                                    ->whereColumn('completed_at', '<=', 'sla_deadline')
                                    ->orWhere(function (Builder $sub2) use ($now): void {
                                        $sub2->whereNull('completed_at')
                                            ->where('sla_deadline', '>=', $now)
                                            ->whereRaw('TIMESTAMPDIFF(MINUTE, ?, sla_deadline) > (TIMESTAMPDIFF(MINUTE, sla_started_at, sla_deadline) * 0.25)', [$now]);
                                    });
                            });
                        } elseif ($statusSla === 'mendekati_batas') {
                            $q->whereNull('completed_at')
                                ->where('sla_deadline', '>=', $now)
                                ->whereRaw('TIMESTAMPDIFF(MINUTE, ?, sla_deadline) <= (TIMESTAMPDIFF(MINUTE, sla_started_at, sla_deadline) * 0.25)', [$now]);
                        }
                    });
                }
            )
            ->when(
                $filters['search'] ?? null,
                function (Builder $query, string $search): Builder {
                    return $query->where(function (Builder $query) use ($search): void {
                        $query
                            ->whereLike('ticket_number', "%{$search}%")
                            ->orWhereHas(
                                'reporter',
                                fn (Builder $reporterQuery): Builder => $reporterQuery
                                    ->whereLike('name', "%{$search}%"),
                            )
                            ->orWhereHas(
                                'unit',
                                fn (Builder $unitQuery): Builder => $unitQuery
                                    ->whereLike('unit_name', "%{$search}%"),
                            );
                    });
                },
            )
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Ticket
    {
        return Ticket::create($attributes);
    }

    public function latestTicketNumber(TicketService $service, string $numberPrefix): ?string
    {
        return Ticket::query()
            ->where('service', $service->value)
            ->whereLike('ticket_number', $numberPrefix.'%')
            ->lockForUpdate()
            ->orderByDesc('ticket_number')
            ->value('ticket_number');
    }

    public function loadSummary(Ticket $ticket): Ticket
    {
        return $ticket->load($this->summaryRelations());
    }

    public function loadDetail(Ticket $ticket): Ticket
    {
        return $ticket->load([
            'asset:id,asset_code_id,brand,status',
            'asset.assetCode.location:id,name',
            'asset.assetCode.item:id,name',
            'assignedOfficer:id,name',
            'classifiedBy:id,name',
            'handlings.handledBy:id,name',
            'handlings.ticket:id,status',
            'reporter:id,name',
            'sarprasDetail.sarprasCategory:id,name',
            'statusHistories:id,ticket_id,from_status,to_status,changed_by_id,notes,created_at',
            'statusHistories.changedBy:id,name',
            'tikDetail.itTag:id,name',
            'tikDetail.qualityCategory:id,name',
            'unit:id,unit_name',
        ]);
    }

    /**
     * @return list<string>
     */
    private function summaryRelations(): array
    {
        return [
            'asset:id,asset_code_id,brand,status',
            'asset.assetCode.location:id,name',
            'asset.assetCode.item:id,name',
            'assignedOfficer:id,name',
            'classifiedBy:id,name',
            'reporter:id,name',
            'sarprasDetail.sarprasCategory:id,name',
            'statusHistories:id,ticket_id,to_status,notes,created_at',
            'tikDetail.itTag:id,name',
            'tikDetail.qualityCategory:id,name',
            'unit:id,unit_name',
        ];
    }
}
