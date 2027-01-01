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

namespace LongitudeOne\SpatialDecoder\Strategy;

use LongitudeOne\SpatialCore\Enum\SpatialModelEnum;

/** Decode raw SQL Server native Geography values. */
final class SqlServerGeographyDecoderStrategy extends AbstractSqlServerDecoderStrategy
{
    /** Identify the native column type independently of the stored SRID. */
    protected function family(): SpatialModelEnum
    {
        return SpatialModelEnum::GEOGRAPHY;
    }
}
