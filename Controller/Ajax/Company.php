<?php

declare(strict_types=1);

namespace Kkkonrad\Gus\Controller\Ajax;

use Kkkonrad\Gus\Api\GusCompanyServiceInterface;
use Kkkonrad\Gus\Exception\GusApiException;
use Kkkonrad\Gus\Model\Config;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\CsrfAwareActionInterface;
use Magento\Framework\App\Request\InvalidRequestException;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Serialize\SerializerInterface;
use Psr\Log\LoggerInterface;

class Company extends Action implements HttpPostActionInterface, CsrfAwareActionInterface
{
    public function __construct(
        Context $context,
        private readonly JsonFactory $jsonFactory,
        private readonly GusCompanyServiceInterface $gusCompanyService,
        private readonly Config $config,
        private readonly SerializerInterface $serializer,
        private readonly LoggerInterface $logger
    ) {
        parent::__construct($context);
    }

    public function execute(): Json
    {
        $result = $this->jsonFactory->create();

        if (!$this->config->isEnabled()) {
            return $result->setData([
                'success' => false,
                'message' => (string)__('The GUS lookup service is currently disabled.'),
            ]);
        }

        $nip = $this->getNipFromRequest();
        if ($nip === '') {
            return $result->setData([
                'success' => false,
                'message' => (string)__('Please provide a NIP number.'),
            ]);
        }

        try {
            $companyData = $this->gusCompanyService->findByNip($nip);

            return $result->setData([
                'success' => true,
                'data' => $companyData->toArray(),
            ]);
        } catch (GusApiException $e) {
            return $result->setData([
                'success' => false,
                'message' => $e->getMessage(),
            ]);
        } catch (\Throwable $e) {
            $this->logger->error('Kkkonrad_Gus: unexpected error during company lookup', ['exception' => $e]);

            return $result->setData([
                'success' => false,
                'message' => (string)__('An unexpected error occurred while contacting GUS. Please try again later.'),
            ]);
        }
    }

    private function getNipFromRequest(): string
    {
        $nip = (string)$this->getRequest()->getParam('nip', '');

        if ($nip === '' && $this->getRequest()->getContent()) {
            try {
                $body = $this->serializer->unserialize((string)$this->getRequest()->getContent());
                $nip = (string)($body['nip'] ?? '');
            } catch (\InvalidArgumentException $e) {
                $nip = '';
            }
        }

        return trim($nip);
    }

    public function createCsrfValidationException(RequestInterface $request): ?InvalidRequestException
    {
        return null;
    }

    public function validateForCsrf(RequestInterface $request): ?bool
    {
        // Read-only lookup with no side effects on customer/quote data; safe to exempt from form-key CSRF checks.
        return true;
    }
}
