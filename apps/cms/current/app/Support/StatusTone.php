<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Jedna mapa status -> ton značke za sve domene (DES-16). Isti status ima isti ton na svakom ekranu.
 * Tonovi: success, warning, danger, info, neutral; pill() ih prevodi u modifikator a1-pill--*.
 * Odluka do potvrde vlasnika: expired je warning (kao u garancijama), shipped je info (kao OrderStatus).
 * Author: Ald1n <https://ald1n.com>
 */
final class StatusTone
{
    public const SUCCESS = 'success';
    public const WARNING = 'warning';
    public const DANGER = 'danger';
    public const INFO = 'info';
    public const NEUTRAL = 'neutral';

    /** @var array<string,string> */
    public const MAP = [
        // Zajedničko
        'active' => self::SUCCESS,
        'completed' => self::SUCCESS,
        'closed' => self::SUCCESS,
        'paid' => self::SUCCESS,
        'received' => self::SUCCESS,
        'cancelled' => self::DANGER,
        'overdue' => self::DANGER,
        'escalated' => self::DANGER,
        'expired' => self::WARNING,
        'pending' => self::WARNING,
        'due' => self::WARNING,
        'disputed' => self::WARNING,
        'submitted' => self::WARNING,
        'planned' => self::WARNING,
        'new' => self::WARNING,
        'processing' => self::WARNING,
        'confirmed' => self::WARNING,
        'contacted' => self::INFO,
        'promised' => self::INFO,
        'installment_plan' => self::INFO,
        'scheduled' => self::INFO,
        'ordered' => self::INFO,
        'shipped' => self::INFO,
        'en_route' => self::INFO,
        'on_site' => self::INFO,
        'void' => self::NEUTRAL,
        'draft' => self::NEUTRAL,
        'inactive' => self::NEUTRAL,
        'monitoring' => self::NEUTRAL,
    ];

    /** Ton statusa; nepoznat status je neutralan. */
    public static function tone(?string $status): string
    {
        return self::MAP[(string) $status] ?? self::NEUTRAL;
    }

    /** CSS modifikator značke, npr. "a1-pill--ok". */
    public static function pill(?string $status): string
    {
        return 'a1-pill--'.match (self::tone($status)) {
            self::SUCCESS => 'ok',
            self::NEUTRAL => 'off',
            default => self::tone($status),
        };
    }
}
