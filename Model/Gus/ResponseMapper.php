<?php

declare(strict_types=1);

namespace Kkkonrad\Gus\Model\Gus;

use GusApi\SearchReport;
use Kkkonrad\Gus\Model\Data\CompanyData;

/**
 * Maps a GUS {@see SearchReport} (or a previously cached array) into a CompanyData DTO.
 */
class ResponseMapper
{
    public function mapReport(SearchReport $report): CompanyData
    {
        return new CompanyData(
            nip: trim($report->getNip()),
            regon: trim($report->getRegon()),
            name: trim($report->getName()),
            street: trim($report->getStreet()),
            buildingNumber: trim($report->getPropertyNumber()),
            apartmentNumber: trim($report->getApartmentNumber()),
            city: trim($report->getCity()),
            postcode: trim($report->getZipCode()),
            voivodeship: trim($report->getProvince()),
        );
    }

    /**
     * Rebuilds a DTO from the array produced by {@see CompanyData::toArray()} (used for caching).
     *
     * @param array<string, string> $data
     */
    public function fromArray(array $data): CompanyData
    {
        return new CompanyData(
            nip: (string)($data['nip'] ?? ''),
            regon: (string)($data['regon'] ?? ''),
            name: (string)($data['name'] ?? ''),
            street: (string)($data['street'] ?? ''),
            buildingNumber: (string)($data['building_number'] ?? ''),
            apartmentNumber: (string)($data['apartment_number'] ?? ''),
            city: (string)($data['city'] ?? ''),
            postcode: (string)($data['postcode'] ?? ''),
            voivodeship: (string)($data['voivodeship'] ?? ''),
            countryId: (string)($data['country_id'] ?? 'PL'),
        );
    }
}
