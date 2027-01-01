<?php

/*
 * This file is part of the LongitudeOne Spatial project.
 *
 * Copyright (c) 2026-2027 Alexandre Tranchant <alexandre.tranchant@gmail.com>
 *
 * See LICENSE for copyright and license information.
 *
 */

declare(strict_types=1);

namespace LongitudeOne\SpatialDecoder\Strategy\SqlServer;

use LongitudeOne\SpatialDecoder\Exception\InvalidArgumentException;

/**
 * Bounds all little-endian reads against one SQL Server value.
 *
 * @internal
 */
final class NativeReader
{
    private int $offset = 0;

    /** @param string $data raw native bytes */
    public function __construct(private readonly string $data)
    {
    }

    /**
     * Read one byte, advancing the cursor.
     *
     * @phpstan-impure
     */
    public function byte(): int
    {
        return \ord($this->read(1));
    }

    /**
     * Read a count only if the corresponding records fit in the remaining input.
     *
     * @param int $recordSize number of bytes per record
     */
    public function count(int $recordSize): int
    {
        $count = $this->uint32();
        $this->requireRecords($count, $recordSize);

        return $count;
    }

    /** Read a coordinate, rejecting non-finite values and SQL Server's missing-ordinate marker. */
    public function double(): float
    {
        $value = unpack('evalue', $this->read(8))['value'] ?? null;
        if (!\is_float($value) || !is_finite($value)) {
            throw new InvalidArgumentException('SQL Server native ordinates must all be present and finite.');
        }

        return $value;
    }

    /** Reject any bytes past the supported representation. */
    public function finish(): void
    {
        if ($this->offset !== \strlen($this->data)) {
            throw new InvalidArgumentException('Unexpected trailing bytes in SQL Server native value.');
        }
    }

    /** Read a signed SRID or offset. */
    public function int32(): int
    {
        $value = $this->uint32();

        return $value >= 0x80000000 ? $value - 0x100000000 : $value;
    }

    /**
     * Check available bytes without multiplying an untrusted count.
     *
     * @param int $count      number of records
     * @param int $recordSize number of bytes per record
     */
    public function requireRecords(int $count, int $recordSize): void
    {
        if ($count < 0 || $count > intdiv(\strlen($this->data) - $this->offset, $recordSize)) {
            throw new InvalidArgumentException('Truncated SQL Server native field or impossible record count.');
        }
    }

    /** @param int $length field length in bytes */
    private function read(int $length): string
    {
        $this->requireRecords(1, $length);
        $value = substr($this->data, $this->offset, $length);
        $this->offset += $length;

        return $value;
    }

    /** Read a little-endian unsigned 32-bit field. */
    private function uint32(): int
    {
        $value = unpack('Vvalue', $this->read(4))['value'] ?? null;
        if (!\is_int($value)) {
            throw new InvalidArgumentException('Invalid SQL Server native integer.');
        }

        return $value;
    }
}
