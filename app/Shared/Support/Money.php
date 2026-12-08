<?php

namespace App\Shared\Support;

use InvalidArgumentException;

/**
 * Decimal money with a scale of 2.
 *
 * Item totals use half-away-from-zero rounding on quantity × unit price.
 * Quantity may have 3 decimal places and unit price 2. The product is
 * calculated with bcmath, then rounded to cents. Positive half values round
 * away from zero: 1.225 becomes 1.23, and 1.005 × 1.11 = 1.11555 becomes 1.12.
 *
 * Equal splits use the largest-remainder method in integer cents. Members are
 * ordered by member id ascending. The first (total cents % member count)
 * members each receive one extra cent.
 *
 * 100.00 split across three members is 33.34 + 33.33 + 33.33.
 */
final class Money
{
    public const SCALE = 2;

    private function __construct(private readonly string $amount) {}

    public static function of(string|int $amount): self
    {
        if (is_int($amount)) {
            $amount = (string) $amount;
        }

        if (! preg_match('/^-?\d+(\.\d+)?$/', $amount)) {
            throw new InvalidArgumentException("Invalid money amount [{$amount}].");
        }

        return new self(self::roundHalfAwayFromZero($amount, self::SCALE));
    }

    public static function zero(): self
    {
        return new self('0.00');
    }

    public static function fromCents(int $cents): self
    {
        $negative = $cents < 0;
        $cents = abs($cents);
        $amount = intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);

        if ($amount === '0.00') {
            return self::zero();
        }

        return new self(($negative ? '-' : '').$amount);
    }

    public static function lineTotal(string $quantity, string $unitPrice): self
    {
        self::assertNonNegativeDecimal($quantity, 3, 'quantity');
        self::assertNonNegativeDecimal($unitPrice, 2, 'unit price');

        return new self(self::roundHalfAwayFromZero(bcmul($quantity, $unitPrice, 6), self::SCALE));
    }

    public function amount(): string
    {
        return $this->amount;
    }

    public function cents(): int
    {
        return (int) bcmul($this->amount, '100', 0);
    }

    public function plus(self $other): self
    {
        return self::of(bcadd($this->amount, $other->amount, self::SCALE));
    }

    public function minus(self $other): self
    {
        return self::of(bcsub($this->amount, $other->amount, self::SCALE));
    }

    public function equals(self $other): bool
    {
        return self::compare($this, $other) === 0;
    }

    public static function compare(self|string|int $left, self|string|int $right): int
    {
        $left = $left instanceof self ? $left : self::of($left);
        $right = $right instanceof self ? $right : self::of($right);

        return bccomp($left->amount, $right->amount, self::SCALE);
    }

    public function greaterThan(self $other): bool
    {
        return bccomp($this->amount, $other->amount, self::SCALE) === 1;
    }

    public function isZero(): bool
    {
        return $this->equals(self::zero());
    }

    public function isPositive(): bool
    {
        return bccomp($this->amount, '0', self::SCALE) === 1;
    }

    public function isNegative(): bool
    {
        return bccomp($this->amount, '0', self::SCALE) === -1;
    }

    /**
     * @param  list<int>  $memberIds
     * @return array<int, self>
     */
    public function allocateByMemberId(array $memberIds): array
    {
        if ($this->isNegative()) {
            throw new InvalidArgumentException('Cannot allocate a negative amount.');
        }

        $ids = array_map(static fn (int|string $id): int => (int) $id, array_values($memberIds));

        if ($ids === []) {
            throw new InvalidArgumentException('At least one member is required to allocate an amount.');
        }

        sort($ids, SORT_NUMERIC);

        if (count($ids) !== count(array_unique($ids))) {
            throw new InvalidArgumentException('A member can only appear once in an allocation.');
        }

        $totalCents = $this->cents();
        $count = count($ids);
        $base = intdiv($totalCents, $count);
        $remainder = $totalCents % $count;
        $shares = [];

        foreach ($ids as $index => $id) {
            $shares[$id] = self::fromCents($base + ($index < $remainder ? 1 : 0));
        }

        return $shares;
    }

    public static function roundHalfAwayFromZero(string $amount, int $scale): string
    {
        if (! preg_match('/^(-?)(\d+)(?:\.(\d+))?$/', $amount, $matches)) {
            throw new InvalidArgumentException("Invalid decimal amount [{$amount}].");
        }

        $negative = $matches[1] === '-';
        $whole = $matches[2];
        $fraction = str_pad($matches[3] ?? '', $scale + 1, '0');
        $keep = substr($fraction, 0, $scale);
        $nextDigit = (int) $fraction[$scale];
        $digits = $nextDigit >= 5 ? self::incrementDigits($whole.$keep) : $whole.$keep;

        if (strlen($digits) <= $scale) {
            $digits = str_pad($digits, $scale + 1, '0', STR_PAD_LEFT);
        }

        $major = substr($digits, 0, strlen($digits) - $scale);
        $minor = substr($digits, -$scale);
        $normalized = $major.'.'.$minor;

        if ($negative && $normalized !== '0.'.str_repeat('0', $scale)) {
            return '-'.$normalized;
        }

        return $normalized;
    }

    private static function incrementDigits(string $digits): string
    {
        $chars = str_split($digits);
        $carry = 1;

        for ($index = count($chars) - 1; $index >= 0 && $carry === 1; $index--) {
            $sum = ((int) $chars[$index]) + $carry;
            $chars[$index] = (string) ($sum % 10);
            $carry = intdiv($sum, 10);
        }

        $result = implode('', $chars);

        return $carry === 1 ? '1'.$result : $result;
    }

    private static function assertNonNegativeDecimal(string $value, int $scale, string $label): void
    {
        if (! preg_match('/^\d+(\.\d+)?$/', $value)) {
            throw new InvalidArgumentException("Invalid {$label} [{$value}].");
        }

        $fraction = explode('.', $value)[1] ?? '';

        if (strlen($fraction) > $scale) {
            throw new InvalidArgumentException("The {$label} must have at most {$scale} decimal places.");
        }
    }
}
