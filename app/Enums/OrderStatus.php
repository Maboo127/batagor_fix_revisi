<?php

namespace App\Enums;

enum OrderStatus: string
{
    case WaitingPayment = 'waiting_payment';
    case PaymentSuccess = 'payment_success';
    case WaitingProcessing = 'waiting_processing';
    case Preparing = 'preparing';
    case ReadyForPickup = 'ready_for_pickup';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::WaitingPayment => 'Menunggu Pembayaran',
            self::PaymentSuccess => 'Pembayaran Berhasil',
            self::WaitingProcessing => 'Menunggu Diproses',
            self::Preparing => 'Sedang Dibuat',
            self::ReadyForPickup => 'Siap Diambil',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::WaitingPayment => 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300',
            self::PaymentSuccess => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300',
            self::WaitingProcessing => 'bg-sky-100 text-sky-800 dark:bg-sky-900/40 dark:text-sky-300',
            self::Preparing => 'bg-orange-100 text-orange-800 dark:bg-orange-900/40 dark:text-orange-300',
            self::ReadyForPickup => 'bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300',
            self::Completed => 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300',
            self::Cancelled => 'bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300',
        };
    }
}
