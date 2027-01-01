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

use LongitudeOne\SpatialDecoder\Exception\InvalidArgumentException;
use LongitudeOne\SpatialDecoder\Strategy\GeoJson\GeoJsonGeometryDecoder;
use LongitudeOne\SpatialTypes\Builder\SpatialBuilder;
use LongitudeOne\SpatialTypes\Exception\SpatialTypeExceptionInterface;
use LongitudeOne\SpatialTypes\Interfaces\SpatialInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/** Decode RFC 7946 geometry objects from JSON text. */
final class GeoJsonDecoderStrategy extends AbstractSpatialDecoderStrategy implements StringDecoderStrategyInterface
{
    /**
     * Configure whether decoded objects carry the LongitudeOne WGS 84 SRID.
     *
     * @param OptionsResolver $resolver local strategy options resolver
     */
    public function configureOptions(OptionsResolver $resolver): void
    {
        parent::configureOptions($resolver);
        $resolver->setDefault('assign_srid', true);
        $resolver->setAllowedTypes('assign_srid', 'bool');
    }

    /**
     * Decode one GeoJSON geometry, preserving longitude, latitude and optional altitude.
     *
     * @param string $data GeoJSON geometry document
     *
     * @throws InvalidArgumentException when the document is malformed or unsupported
     */
    public function decode(string $data): SpatialInterface
    {
        $builder = SpatialBuilder::create()->family($this->mode)->srid(true === $this->options['assign_srid'] ? 4326 : 0);
        $builder = $this->mutable ? $builder->mutable() : $builder->immutable();

        try {
            $geometry = json_decode($data, false, 512, \JSON_THROW_ON_ERROR);

            return new GeoJsonGeometryDecoder($builder)->decode($geometry);
        } catch (\JsonException $exception) {
            throw new InvalidArgumentException('Malformed GeoJSON JSON document.', 0, $exception);
        } catch (SpatialTypeExceptionInterface $exception) {
            throw new InvalidArgumentException('The GeoJSON geometry cannot be represented as a spatial object.', 0, $exception);
        }
    }
}
