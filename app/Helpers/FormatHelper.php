<?php
/**
 * Formatting & Bengali Language Helper
 * Smart House & Mess Management System
 */

namespace App\Helpers;

class FormatHelper {

    private static array $enDigits = ['0','1','2','3','4','5','6','7','8','9'];
    private static array $bnDigits = ['০','১','২','৩','৪','৫','৬','৭','৮','৯'];

    private static array $bnMonths = [
        1 => 'জানুয়ারি', 2 => 'ফেব্রুয়ারি', 3 => 'মার্চ', 4 => 'এপ্রিল',
        5 => 'মে', 6 => 'জুন', 7 => 'জুলাই', 8 => 'আগস্ট',
        9 => 'সেপ্টেম্বর', 10 => 'অক্টোবর', 11 => 'নভেম্বর', 12 => 'ডিসেম্বর'
    ];

    // Convert English numbers to Bengali numbers
    public static function bnNum($number): string {
        return str_replace(self::$enDigits, self::$bnDigits, (string)$number);
    }

    // Convert Bengali numbers to English numbers
    public static function enNum($number): string {
        return str_replace(self::$bnDigits, self::$enDigits, (string)$number);
    }

    // Format Taka Currency
    public static function formatTaka($amount, bool $showSymbol = true, bool $inBengali = true): string {
        $formatted = number_format((float)$amount, 2, '.', ',');
        if ($inBengali) {
            $formatted = self::bnNum($formatted);
        }
        return $showSymbol ? $formatted . ' ৳' : $formatted;
    }

    // Get Bengali Month Name
    public static function getBnMonth(int $monthNum): string {
        return self::$bnMonths[$monthNum] ?? '';
    }

    // Format Date (e.g. 2025-03-15 -> ১৫ মার্চ, ২০২৫)
    public static function formatDate(?string $dateStr, bool $inBengali = true): string {
        if (!$dateStr || $dateStr === '0000-00-00') return '-';
        $timestamp = strtotime($dateStr);
        if (!$timestamp) return '-';

        $day = date('d', $timestamp);
        $month = (int)date('m', $timestamp);
        $year = date('Y', $timestamp);

        if ($inBengali) {
            return self::bnNum($day) . ' ' . self::getBnMonth($month) . ', ' . self::bnNum($year);
        }

        return date('d M, Y', $timestamp);
    }

    // Status Badge Helper HTML
    public static function statusBadge(string $status): string {
        switch ($status) {
            case 'active':
            case 'open':
                return '<span class="badge bg-success"><i class="fas fa-check-circle me-1"></i> সক্রিয়</span>';
            case 'inactive':
            case 'suspended':
            case 'expired':
                return '<span class="badge bg-danger"><i class="fas fa-times-circle me-1"></i> নিষ্ক্রিয়</span>';
            case 'locked':
                return '<span class="badge bg-warning text-dark"><i class="fas fa-lock me-1"></i> লক করা</span>';
            case 'cancelled':
                return '<span class="badge bg-secondary"><i class="fas fa-ban me-1"></i> বাতিল</span>';
            default:
                return '<span class="badge bg-info text-dark">' . htmlspecialchars($status) . '</span>';
        }
    }
}
