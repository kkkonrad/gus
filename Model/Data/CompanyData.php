<?php

declare(strict_types=1);

namespace Kkkonrad\Gus\Model\Data;

use Kkkonrad\Gus\Api\Data\CompanyDataInterface;

class CompanyData implements CompanyDataInterface
{
    public function __construct(
        private readonly string $nip,
        private readonly string $regon,
        private readonly string $name,
        private readonly string $street,
        private readonly string $buildingNumber,
        private readonly string $apartmentNumber,
        private readonly string $city,
        private readonly string $postcode,
        private readonly string $voivodeship,
        private readonly string $countryId = 'PL'
    ) {
    }

    public function getNip(): string
    {
        return $this->nip;
    }

    public function getRegon(): string
    {
        return $this->regon;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getStreet(): string
    {
        return $this->street;
    }

    public function getBuildingNumber(): string
    {
        return $this->buildingNumber;
    }

    public function getApartmentNumber(): string
    {
        return $this->apartmentNumber;
    }

    public function getCity(): string
    {
        return $this->city;
    }

    public function getPostcode(): string
    {
        return $this->postcode;
    }

    public function getVoivodeship(): string
    {
        return $this->voivodeship;
    }

    public function getCountryId(): string
    {
        return $this->countryId;
    }

    public function getStreetLine(): string
    {
        if ($this->street === '') {
            // Rural addresses often carry only a house number, no street name.
            return trim($this->buildingNumber . ($this->apartmentNumber !== '' ? '/' . $this->apartmentNumber : ''));
        }

        $line = $this->street;
        if ($this->buildingNumber !== '') {
            $line .= ' ' . $this->buildingNumber;
        }
        if ($this->apartmentNumber !== '') {
            $line .= '/' . $this->apartmentNumber;
        }

        return trim($line);
    }

    public function toArray(): array
    {
        return [
            'nip' => $this->getNip(),
            'regon' => $this->getRegon(),
            'name' => $this->getName(),
            'street' => $this->getStreet(),
            'building_number' => $this->getBuildingNumber(),
            'apartment_number' => $this->getApartmentNumber(),
            'street_line' => $this->getStreetLine(),
            'city' => $this->getCity(),
            'postcode' => $this->getPostcode(),
            'voivodeship' => $this->getVoivodeship(),
            'country_id' => $this->getCountryId(),
        ];
    }
}
