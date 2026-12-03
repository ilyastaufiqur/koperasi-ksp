<?php

declare(strict_types=1);

namespace App\Services;

use DateTimeImmutable;
use InvalidArgumentException;
use RuntimeException;

final class LoanCalculatorService
{
    private const SCALE = 12;
    private const MONEY_SCALE = 2;
    private const MAX_TERM_MONTHS = 120;

    public function simulate(
        string $principal,
        string $interestRate,
        int $termMonths,
        string $method,
        string $applicationDate
    ): array {
        $this->ensureBcMath();

        $principal = $this->normalize($principal);
        $interestRate = $this->normalize($interestRate);

        if (bccomp($principal, '0', self::SCALE) <= 0) {
            throw new InvalidArgumentException('Pokok pinjaman harus lebih besar dari nol.');
        }

        if (bccomp($interestRate, '0', self::SCALE) < 0) {
            throw new InvalidArgumentException('Suku bunga tidak boleh negatif.');
        }

        if ($termMonths < 1 || $termMonths > self::MAX_TERM_MONTHS) {
            throw new InvalidArgumentException('Jangka waktu pinjaman tidak valid.');
        }

        $method = strtolower(trim($method));

        if (!in_array($method, ['flat', 'effective'], true)) {
            throw new InvalidArgumentException('Metode bunga tidak valid.');
        }

        $startDate = $this->parseDate($applicationDate);

        $monthlyRate = bcdiv($interestRate, '100', self::SCALE);

        $schedule = $method === 'flat'
            ? $this->generateFlatSchedule(
                $principal,
                $monthlyRate,
                $termMonths,
                $startDate
            )
            : $this->generateEffectiveSchedule(
                $principal,
                $monthlyRate,
                $termMonths,
                $startDate
            );

        $totalInterest = '0.00';
        $totalPayment = '0.00';

        foreach ($schedule as $item) {
            $totalInterest = bcadd(
                $totalInterest,
                $item['interest_amount'],
                self::MONEY_SCALE
            );

            $totalPayment = bcadd(
                $totalPayment,
                $item['total_amount'],
                self::MONEY_SCALE
            );
        }

        return [
            'principal_amount' => $principal,
            'interest_rate' => $interestRate,
            'interest_method' => $method,
            'term_months' => $termMonths,
            'total_interest' => $totalInterest,
            'total_payment' => $totalPayment,
            'installment_amount' => $schedule[0]['total_amount'],
            'schedule' => $schedule,
        ];
    }

    private function generateFlatSchedule(
        string $principal,
        string $monthlyRate,
        int $termMonths,
        DateTimeImmutable $startDate
    ): array {
        $schedule = [];

        $basePrincipal = bcdiv(
            $principal,
            (string) $termMonths,
            self::SCALE
        );

        $interest = $this->roundMoney(
            bcmul($principal, $monthlyRate, self::SCALE)
        );

        $paidPrincipal = '0.00';

        for ($period = 1; $period <= $termMonths; $period++) {
            $principalAmount = $period === $termMonths
                ? bcsub($principal, $paidPrincipal, self::MONEY_SCALE)
                : $this->roundMoney($basePrincipal);

            $paidPrincipal = bcadd(
                $paidPrincipal,
                $principalAmount,
                self::MONEY_SCALE
            );

            $total = bcadd(
                $principalAmount,
                $interest,
                self::MONEY_SCALE
            );

            $schedule[] = [
                'installment_number' => $period,
                'due_date' => $this->dueDate($startDate, $period),
                'principal_amount' => $principalAmount,
                'interest_amount' => $interest,
                'total_amount' => $total,
                'remaining_principal' => bcsub(
                    $principal,
                    $paidPrincipal,
                    self::MONEY_SCALE
                ),
            ];
        }

        return $schedule;
    }

    private function generateEffectiveSchedule(
        string $principal,
        string $monthlyRate,
        int $termMonths,
        DateTimeImmutable $startDate
    ): array {
        $schedule = [];

        if (bccomp($monthlyRate, '0', self::SCALE) === 0) {
            return $this->generateFlatSchedule(
                $principal,
                '0',
                $termMonths,
                $startDate
            );
        }

        $onePlusRate = bcadd('1', $monthlyRate, self::SCALE);

        $power = '1';

        for ($i = 0; $i < $termMonths; $i++) {
            $power = bcmul($power, $onePlusRate, self::SCALE);
        }

        $denominator = bcsub(
            '1',
            bcdiv('1', $power, self::SCALE),
            self::SCALE
        );

        if (bccomp($denominator, '0', self::SCALE) <= 0) {
            throw new RuntimeException('Perhitungan anuitas tidak valid.');
        }

        $payment = $this->roundMoney(
            bcdiv(
                bcmul($principal, $monthlyRate, self::SCALE),
                $denominator,
                self::SCALE
            )
        );

        $remaining = $principal;

        for ($period = 1; $period <= $termMonths; $period++) {
            $interest = $this->roundMoney(
                bcmul($remaining, $monthlyRate, self::SCALE)
            );

            $principalAmount = $period === $termMonths
                ? $remaining
                : bcsub($payment, $interest, self::MONEY_SCALE);

            if (bccomp($principalAmount, '0', self::MONEY_SCALE) < 0) {
                throw new RuntimeException('Angsuran pokok tidak valid.');
            }

            if (bccomp($principalAmount, $remaining, self::MONEY_SCALE) > 0) {
                $principalAmount = $remaining;
            }

            $total = bcadd(
                $principalAmount,
                $interest,
                self::MONEY_SCALE
            );

            $remaining = bcsub(
                $remaining,
                $principalAmount,
                self::MONEY_SCALE
            );

            $schedule[] = [
                'installment_number' => $period,
                'due_date' => $this->dueDate($startDate, $period),
                'principal_amount' => $principalAmount,
                'interest_amount' => $interest,
                'total_amount' => $total,
                'remaining_principal' => $remaining,
            ];
        }

        return $schedule;
    }

    private function dueDate(
        DateTimeImmutable $startDate,
        int $period
    ): string {
        $firstMonth = $startDate->modify('first day of next month');
        $targetMonth = $firstMonth->modify('+' . ($period - 1) . ' months');

        $day = (int) $startDate->format('d');
        $lastDay = (int) $targetMonth->format('t');

        return $targetMonth
            ->setDate(
                (int) $targetMonth->format('Y'),
                (int) $targetMonth->format('m'),
                min($day, $lastDay)
            )
            ->format('Y-m-d');
    }

    private function roundMoney(string $amount): string
    {
        $amount = bcadd($amount, '0', 3);

        [$whole, $fraction] = array_pad(
            explode('.', $amount, 2),
            2,
            '000'
        );

        $fraction = str_pad($fraction, 3, '0');

        $cents = (int) substr($fraction, 0, 2);

        if ((int) $fraction[2] >= 5) {
            $cents++;

            if ($cents === 100) {
                $whole = bcadd($whole, '1', 0);
                $cents = 0;
            }
        }

        return $whole . '.' . str_pad(
            (string) $cents,
            2,
            '0',
            STR_PAD_LEFT
        );
    }

    private function normalize(string $value): string
    {
        $value = trim($value);

        if (!preg_match('/^\d{1,17}(?:\.\d{1,12})?$/', $value)) {
            throw new InvalidArgumentException('Format angka tidak valid.');
        }

        return bcadd($value, '0', self::SCALE);
    }

    private function parseDate(string $date): DateTimeImmutable
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        if (
            $parsed === false
            || $parsed->format('Y-m-d') !== $date
        ) {
            throw new InvalidArgumentException('Tanggal tidak valid.');
        }

        return $parsed;
    }

    private function ensureBcMath(): void
    {
        if (!function_exists('bcadd')) {
            throw new RuntimeException('Ekstensi BCMath belum aktif.');
        }
    }
}
