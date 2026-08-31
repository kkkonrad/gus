<?php

declare(strict_types=1);

namespace Kkkonrad\Gus\Block;

use Kkkonrad\Gus\Model\Config;
use Magento\Framework\Serialize\SerializerInterface;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;

class CompanyLookup extends Template
{
    public function __construct(
        Context $context,
        private readonly Config $config,
        private readonly SerializerInterface $serializer,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    public function isEnabled(): bool
    {
        return $this->config->isEnabled();
    }

    public function getAjaxUrl(): string
    {
        return $this->getUrl('gus/ajax/company', ['_secure' => $this->_request->isSecure()]);
    }

    public function getConfigJson(): string
    {
        return $this->serializer->serialize([
            'ajaxUrl' => $this->getAjaxUrl(),
            'autoFillCompany' => $this->config->shouldAutoFillCompany(),
            'setCountryPl' => $this->config->shouldSetCountryPl(),
            'labels' => [
                'button' => (string)__('Fetch from GUS'),
                'loading' => (string)__('Fetching…'),
                'invalidNip' => (string)__('Enter a valid 10-digit NIP first.'),
            ],
        ]);
    }
}
