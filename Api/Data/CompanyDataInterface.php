<?php

declare(strict_types=1);

namespace Kkkonrad\Gus\Api\Data;

interface CompanyDataInterface
{
    public function getNip(): string;

    public function getRegon(): string;

    public function getName(): string;

    public function getStreet(): string;

    public function getBuildingNumber(): string;

    public function getApartmentNumber(): string;

    public function getCity(): string;

    public function getPostcode(): string;

    public function getVoivodeship(): string;

    public function getCountryId(): string;

    /**
     * Single-line street address suitable for a checkout street[1] field.
     */
    public function getStreetLine(): string;

    public function toArray(): array;
}
