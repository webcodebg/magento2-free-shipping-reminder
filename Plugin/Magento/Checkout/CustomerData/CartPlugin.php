<?php
/**
 * @package   Webcode_FreeShippingReminder
 * @copyright Copyright © 2026 Webcode (https://webcode.bg/)
 * @license   https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */
declare(strict_types=1);

namespace Webcode\FreeShippingReminder\Plugin\Magento\Checkout\CustomerData;

use Magento\Checkout\CustomerData\Cart;
use Magento\Checkout\Model\Session as CheckoutSession;
use Webcode\FreeShippingReminder\Model\CarrierSubtotal;
use Webcode\FreeShippingReminder\ViewModel\FreeShipping;

/**
 * Adds `free_shipping_amount` to the "cart" customer-data section.
 *
 * The amount the Free Shipping method compares with its threshold (see CarrierSubtotal);
 * the mini cart reminder and a Hyvä theme's own bar read it instead of `subtotalAmount`.
 */
class CartPlugin
{
    /**
     * @param CheckoutSession $checkoutSession
     * @param CarrierSubtotal $carrierSubtotal
     * @param FreeShipping $freeShipping
     */
    public function __construct(
        private readonly CheckoutSession $checkoutSession,
        private readonly CarrierSubtotal $carrierSubtotal,
        private readonly FreeShipping $freeShipping
    ) {
    }

    /**
     * Add the amount counted towards free shipping.
     *
     * @param Cart $subject
     * @param array<string,mixed> $result
     * @return array<string,mixed>
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterGetSectionData(Cart $subject, array $result): array
    {
        $threshold = $this->freeShipping->getSubtotalThreshold();
        if ($threshold <= 0 || empty($result['summary_count'])) {
            return $result;
        }

        $result['free_shipping_amount'] = round(
            $this->carrierSubtotal->getAmount($this->checkoutSession->getQuote(), $threshold),
            4
        );

        return $result;
    }
}
