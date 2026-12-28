<?php

namespace App\Enums;

/**
 * Kejadian pada booking yang diberitahukan lewat email.
 */
enum BookingEvent
{
    case Created;
    case PaymentSubmitted;
    case Confirmed;
    case PaymentRejected;
    case Expired;
    case CancellationRequested;
    case CancellationRejected;
    case Cancelled;
    case OperatorCancellationRequested;
    case ItemCancellationRejected;
    case ItemCancelled;
    case ProductWithdrawn;
}
