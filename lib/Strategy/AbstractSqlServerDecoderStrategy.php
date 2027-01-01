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
use LongitudeOne\SpatialDecoder\Exception\InvalidArgumentException;
use LongitudeOne\SpatialDecoder\Strategy\SqlServer\NativeDecoder;
use LongitudeOne\SpatialTypes\Exception\SpatialTypeExceptionInterface;
use LongitudeOne\SpatialTypes\Interfaces\SpatialInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Shared entry point for the two SQL Server native column types.
 *
 * @internal
 */
abstract class AbstractSqlServerDecoderStrategy extends AbstractConfigurableStrategy implements StringDecoderStrategyInterface
{
    /** @param OptionsResolver $resolver the local options resolver */
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('mutable', false);
        $resolver->setAllowedTypes('mutable', 'bool');
    }

    /**
     * Decode one complete result from SQL Server's Serialize() method.
     *
     * @param string $data raw SQL Server native bytes
     *
     * @throws InvalidArgumentException for malformed or unsupported native values
     */
    public function decode(string $data): SpatialInterface
    {
        try {
            return new NativeDecoder($this->family(), true === $this->options['mutable'])->decode($data);
        } catch (SpatialTypeExceptionInterface $exception) {
            throw new InvalidArgumentException('SQL Server native value cannot be represented by Spatial Types.', 0, $exception);
        }
    }

    /** Identify the native column type independently of the stored SRID. */
    abstract protected function family(): SpatialModelEnum;
}
