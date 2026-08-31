<?php

declare(strict_types=1);

namespace Kkkonrad\Gus\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

class Environment implements OptionSourceInterface
{
    public const TEST = 'test';
    public const PRODUCTION = 'production';

    public function toOptionArray(): array
    {
        return [
            ['value' => self::TEST, 'label' => __('Test (Sandbox)')],
            ['value' => self::PRODUCTION, 'label' => __('Production')],
        ];
    }
}
