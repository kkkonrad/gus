<?php

declare(strict_types=1);

namespace Kkkonrad\Gus\Model\Gus;

use GusApi\Client\GusApiClient;
use GusApi\Client\SoapClient as GusSoapClient;
use GusApi\Context\Context;
use GusApi\Environment\EnvironmentFactory;
use GusApi\GusApi;
use GusApi\Type\Response\GetBulkReportResponseRaw;
use GusApi\Type\Response\GetFullReportResponseRaw;
use GusApi\Type\Response\GetValueResponse;
use GusApi\Type\Response\LoginResponse;
use GusApi\Type\Response\LogoutResponse;
use GusApi\Type\Response\SearchResponseRaw;
use Kkkonrad\Gus\Exception\GusApiException;
use Kkkonrad\Gus\Model\Config;
use Magento\Framework\Module\Dir;
use Magento\Framework\Phrase;

/**
 * Builds a configured {@see GusApi} client from johnzuk/GusApi.
 *
 * The GUS BIR service presents a certificate chain rooted at "Certum Trusted Root CA",
 * which is not part of this host's system trust store. We therefore pin the official
 * Certum root shipped with the module (etc/ssl/certum-trusted-root-ca.pem) as the SSL
 * trust anchor for both the WSDL fetch and the SOAP calls, keeping peer verification on.
 */
class GusApiFactory
{
    private const MODULE_NAME = 'Kkkonrad_Gus';
    private const CA_BUNDLE_RELATIVE = '/etc/ssl/certum-trusted-root-ca.pem';

    /**
     * @see \GusApi\Client\Builder::build() — kept in sync with the library's own classmap.
     */
    private const CLASS_MAP = [
        'ZalogujResponse' => LoginResponse::class,
        'WylogujResponse' => LogoutResponse::class,
        'GetValueResponse' => GetValueResponse::class,
        'DaneSzukajPodmiotyResponse' => SearchResponseRaw::class,
        'DanePobierzPelnyRaportResponse' => GetFullReportResponseRaw::class,
        'DanePobierzRaportZbiorczyResponse' => GetBulkReportResponseRaw::class,
    ];

    public function __construct(
        private readonly Config $config,
        private readonly Dir $moduleDir
    ) {
    }

    /**
     * @throws GusApiException when no API key is configured or the SOAP client cannot be built.
     */
    public function create(?int $storeId = null): GusApi
    {
        $apiKey = trim($this->config->getApiKey($storeId));
        if ($apiKey === '') {
            throw new GusApiException(new Phrase('No GUS API key is configured for the selected environment.'));
        }

        $timeout = $this->config->getTimeout($storeId);
        $environment = $this->config->isProduction($storeId) ? 'prod' : 'dev';

        try {
            $env = EnvironmentFactory::create($environment);

            $context = new Context();
            $context->setOptions([
                'ssl' => [
                    'cafile' => $this->getCaBundlePath(),
                    'verify_peer' => true,
                    'verify_peer_name' => true,
                ],
                'http' => [
                    'timeout' => $timeout,
                ],
            ]);

            $soapClient = new GusSoapClient($env->getWSDLUrl(), [
                'soap_version' => \SOAP_1_2,
                'trace' => true,
                'style' => \SOAP_DOCUMENT,
                'connection_timeout' => $timeout,
                'cache_wsdl' => \WSDL_CACHE_DISK,
                'stream_context' => $context->getContext(),
                'classmap' => self::CLASS_MAP,
            ]);

            $apiClient = new GusApiClient($soapClient, $env->getServerLocationUrl(), $context);

            return GusApi::createWithApiClient($apiKey, $apiClient);
        } catch (\SoapFault $fault) {
            throw new GusApiException(
                new Phrase('Unable to connect to the GUS API: %1', [$fault->getMessage()]),
                $fault
            );
        }
    }

    private function getCaBundlePath(): string
    {
        return $this->moduleDir->getDir(self::MODULE_NAME) . self::CA_BUNDLE_RELATIVE;
    }
}
