<?php

declare(strict_types=1);

namespace Kkkonrad\Gus\Model;

use GusApi\Exception\InvalidUserKeyException;
use GusApi\Exception\NotFoundException;
use Kkkonrad\Gus\Api\Data\CompanyDataInterface;
use Kkkonrad\Gus\Api\GusCompanyServiceInterface;
use Kkkonrad\Gus\Exception\GusApiException;
use Kkkonrad\Gus\Model\Cache\Type as GusCacheType;
use Kkkonrad\Gus\Model\Gus\GusApiFactory;
use Kkkonrad\Gus\Model\Gus\ResponseMapper;
use Kkkonrad\Gus\Model\Validator\NipValidator;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\Phrase;
use Magento\Framework\Serialize\SerializerInterface;
use Psr\Log\LoggerInterface;

class GusCompanyService implements GusCompanyServiceInterface
{
    private const CACHE_KEY_PREFIX = 'kkkonrad_gus_company_';

    public function __construct(
        private readonly Config $config,
        private readonly GusApiFactory $gusApiFactory,
        private readonly ResponseMapper $responseMapper,
        private readonly NipValidator $nipValidator,
        private readonly CacheInterface $cache,
        private readonly SerializerInterface $serializer,
        private readonly LoggerInterface $logger
    ) {
    }

    public function findByNip(string $nip): CompanyDataInterface
    {
        if (!$this->config->isEnabled()) {
            throw new GusApiException(new Phrase('The GUS lookup service is currently disabled.'));
        }

        $nip = $this->nipValidator->normalize($nip);
        if (!$this->nipValidator->isValid($nip)) {
            throw new GusApiException(new Phrase('"%1" is not a valid NIP number.', [$nip]));
        }

        $cacheKey = $this->getCacheKey($nip);
        if ($this->config->isCacheEnabled()) {
            $cached = $this->cache->load($cacheKey);
            if ($cached !== false) {
                return $this->responseMapper->fromArray($this->serializer->unserialize($cached));
            }
        }

        $companyData = $this->fetchFromGus($nip);

        if ($this->config->isCacheEnabled()) {
            $this->cache->save(
                $this->serializer->serialize($companyData->toArray()),
                $cacheKey,
                [GusCacheType::CACHE_TAG],
                $this->config->getCacheLifetime()
            );
        }

        return $companyData;
    }

    /**
     * @throws GusApiException
     */
    private function fetchFromGus(string $nip): CompanyDataInterface
    {
        $gus = $this->gusApiFactory->create();
        $loggedIn = false;

        try {
            $loggedIn = $gus->login();

            $reports = $gus->getByNip($nip);
            if ($reports === []) {
                throw new GusApiException(
                    new Phrase('No company was found in the GUS registry for the given NIP.')
                );
            }

            return $this->responseMapper->mapReport($reports[0]);
        } catch (NotFoundException $e) {
            throw new GusApiException(
                new Phrase('No company was found in the GUS registry for the given NIP.'),
                $e
            );
        } catch (InvalidUserKeyException $e) {
            throw new GusApiException(new Phrase('GUS rejected the configured API key.'), $e);
        } catch (\SoapFault $fault) {
            $this->logger->warning('Kkkonrad_Gus: GUS SOAP call failed', ['exception' => $fault]);
            throw new GusApiException(
                new Phrase('The GUS API could not be reached: %1', [$fault->getMessage()]),
                $fault
            );
        } finally {
            if ($loggedIn) {
                $this->logout($gus);
            }
        }
    }

    private function logout(\GusApi\GusApi $gus): void
    {
        try {
            $gus->logout();
        } catch (\Throwable $e) {
            // Best-effort: an expired/failed logout must never break the lookup that already succeeded.
            $this->logger->debug('Kkkonrad_Gus: GUS logout call failed', ['exception' => $e]);
        }
    }

    private function getCacheKey(string $nip): string
    {
        return self::CACHE_KEY_PREFIX . $this->config->getEnvironment() . '_' . $nip;
    }
}
