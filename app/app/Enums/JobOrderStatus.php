<?php

namespace App\Enums;

enum JobOrderStatus: string
{
    case Draft = 'draft';
    case AwaitingApproval = 'awaiting_approval';
    case ApprovedReady = 'approved_ready';
    case WaitingForParts = 'waiting_for_parts';
    case InProgress = 'in_progress';
    case OnHold = 'on_hold';
    case ForQualityInspection = 'for_quality_inspection';
    case ReworkRequired = 'rework_required';
    case Completed = 'completed';
    case ReadyForRelease = 'ready_for_release';
    case Released = 'released';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::AwaitingApproval => 'Awaiting Approval',
            self::ApprovedReady => 'Approved / Ready',
            self::WaitingForParts => 'Waiting for Parts',
            self::InProgress => 'In Progress',
            self::OnHold => 'On Hold',
            self::ForQualityInspection => 'For Quality Inspection',
            self::ReworkRequired => 'Rework Required',
            self::Completed => 'Completed',
            self::ReadyForRelease => 'Ready for Release',
            self::Released => 'Released',
            self::Cancelled => 'Cancelled',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Draft => 'bg-slate-100 text-slate-700 border-slate-300',
            self::AwaitingApproval => 'bg-amber-50 text-amber-800 border-amber-300',
            self::ApprovedReady => 'bg-sky-50 text-sky-800 border-sky-300',
            self::WaitingForParts => 'bg-orange-50 text-orange-800 border-orange-300',
            self::InProgress => 'bg-indigo-50 text-indigo-800 border-indigo-300',
            self::OnHold => 'bg-yellow-50 text-yellow-800 border-yellow-300',
            self::ForQualityInspection => 'bg-purple-50 text-purple-800 border-purple-300',
            self::ReworkRequired => 'bg-rose-50 text-rose-800 border-rose-300',
            self::Completed => 'bg-teal-50 text-teal-800 border-teal-300',
            self::ReadyForRelease => 'bg-emerald-50 text-emerald-800 border-emerald-300',
            self::Released => 'bg-green-100 text-green-900 border-green-400',
            self::Cancelled => 'bg-zinc-100 text-zinc-700 border-zinc-300',
        };
    }

    /**
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Draft => [self::AwaitingApproval, self::Cancelled],
            self::AwaitingApproval => [self::ApprovedReady, self::WaitingForParts, self::Cancelled],
            self::ApprovedReady => [self::WaitingForParts, self::InProgress, self::Cancelled],
            self::WaitingForParts => [self::ApprovedReady, self::InProgress, self::Cancelled],
            self::InProgress => [self::OnHold, self::ForQualityInspection, self::WaitingForParts, self::Cancelled],
            self::OnHold => [self::InProgress, self::Cancelled],
            self::ForQualityInspection => [self::Completed, self::ReworkRequired],
            self::ReworkRequired => [self::InProgress, self::Cancelled],
            self::Completed => [self::ReadyForRelease],
            self::ReadyForRelease => [self::Released],
            self::Released, self::Cancelled => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }
}
