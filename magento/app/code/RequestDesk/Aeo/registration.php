<?php
/**
 * Copyright (c) 2026 Content Basis LLC
 *
 * This source file is subject to the Open Software License (OSL 3.0)
 * that is bundled with this package in the file LICENSE.txt.
 * It is also available at https://opensource.org/licenses/OSL-3.0
 *
 * RequestDesk AEO Extension for Magento 2
 * Scores product detail pages for answer-engine optimization and surfaces
 * the highest-earning pages that need supporting content.
 *
 * @category  RequestDesk
 * @package   RequestDesk_Aeo
 * @author    Content Basis LLC
 * @copyright Copyright (c) 2026 Content Basis LLC
 * @license   https://opensource.org/licenses/OSL-3.0 Open Software License 3.0
 */

declare(strict_types=1);

use Magento\Framework\Component\ComponentRegistrar;

ComponentRegistrar::register(
    ComponentRegistrar::MODULE,
    'RequestDesk_Aeo',
    __DIR__
);
