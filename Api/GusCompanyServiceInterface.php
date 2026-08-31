<?php

declare(strict_types=1);

namespace Kkkonrad\Gus\Api;

use Kkkonrad\Gus\Api\Data\CompanyDataInterface;
use Kkkonrad\Gus\Exception\GusApiException;

interface GusCompanyServiceInterface
{
    /**
     * Look up a company in the GUS REGON registry by NIP.
     *
     * @param string $nip
     * @return CompanyDataInterface
     * @throws GusApiException
     */
    public function findByNip(string $nip): CompanyDataInterface;
}
