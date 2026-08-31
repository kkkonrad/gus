<?php

declare(strict_types=1);

namespace Kkkonrad\Gus\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Store\Model\ScopeInterface;

class Config
{
    private const XML_PATH_ENABLE = 'gus/general/enable';
    private const XML_PATH_ENVIRONMENT = 'gus/general/environment';
    private const XML_PATH_TEST_KEY = 'gus/api/test_key';
    private const XML_PATH_PRODUCTION_KEY = 'gus/api/production_key';
    private const XML_PATH_TIMEOUT = 'gus/api/timeout';
    private const XML_PATH_CACHE_ENABLED = 'gus/cache/enabled';
    private const XML_PATH_CACHE_LIFETIME = 'gus/cache/lifetime';
    private const XML_PATH_AUTO_FILL_COMPANY = 'gus/mapping/auto_fill_company';
    private const XML_PATH_SET_COUNTRY_PL = 'gus/mapping/set_country_pl';

    public const ENVIRONMENT_TEST = 'test';
    public const ENVIRONMENT_PRODUCTION = 'production';

    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly EncryptorInterface $encryptor
    ) {
    }

    public function isEnabled(?int $storeId = null): bool
    {
        return (bool)$this->scopeConfig->getValue(
            self::XML_PATH_ENABLE,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    public function getEnvironment(?int $storeId = null): string
    {
        $environment = (string)$this->scopeConfig->getValue(
            self::XML_PATH_ENVIRONMENT,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );

        return $environment === self::ENVIRONMENT_PRODUCTION
            ? self::ENVIRONMENT_PRODUCTION
            : self::ENVIRONMENT_TEST;
    }

    public function isProduction(?int $storeId = null): bool
    {
        return $this->getEnvironment($storeId) === self::ENVIRONMENT_PRODUCTION;
    }

    public function getApiKey(?int $storeId = null): string
    {
        if ($this->isProduction($storeId)) {
            // production_key is an "obscure" field (Encrypted backend model), so the stored
            // value is a cipher text that must be decrypted before it can be sent to GUS.
            $encrypted = (string)$this->scopeConfig->getValue(
                self::XML_PATH_PRODUCTION_KEY,
                ScopeInterface::SCOPE_STORE,
                $storeId
            );

            return $encrypted === '' ? '' : $this->encryptor->decrypt($encrypted);
        }

        return (string)$this->scopeConfig->getValue(
            self::XML_PATH_TEST_KEY,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    public function getTimeout(?int $storeId = null): int
    {
        $timeout = (int)$this->scopeConfig->getValue(
            self::XML_PATH_TIMEOUT,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );

        return $timeout > 0 ? $timeout : 10;
    }

    public function isCacheEnabled(?int $storeId = null): bool
    {
        return (bool)$this->scopeConfig->getValue(
            self::XML_PATH_CACHE_ENABLED,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    public function getCacheLifetime(?int $storeId = null): int
    {
        $lifetime = (int)$this->scopeConfig->getValue(
            self::XML_PATH_CACHE_LIFETIME,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );

        return $lifetime > 0 ? $lifetime : 86400;
    }

    public function shouldAutoFillCompany(?int $storeId = null): bool
    {
        return (bool)$this->scopeConfig->getValue(
            self::XML_PATH_AUTO_FILL_COMPANY,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    public function shouldSetCountryPl(?int $storeId = null): bool
    {
        return (bool)$this->scopeConfig->getValue(
            self::XML_PATH_SET_COUNTRY_PL,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }
}
