<?php
/**
 * @package   Webcode_FreeShippingReminder
 * @copyright Copyright © 2026 Webcode (https://webcode.bg/)
 * @license   https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */
declare(strict_types=1);

namespace Webcode\FreeShippingReminder\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Quote\Model\Quote;
use Magento\Store\Model\ScopeInterface;

/**
 * The cart amount the Free Shipping method compares with its threshold.
 *
 * Not the cart subtotal: Magento compares the subtotal AFTER the discount, and with
 * tax when catalog prices include tax or the method's "Include Tax to Amount" is on
 * (Quote\Address::requestShippingRates() + Freeshipping::isFreeShippingRequired()).
 * Comparing the plain subtotal showed "free delivery reached" for a cart a coupon
 * had pushed below the threshold, and "X left" for a cart that already had it.
 *
 * Reads the same address fields the rate request reads, so both always agree.
 */
class CarrierSubtotal
{
    private const XML_PATH_PRICE_INCLUDES_TAX = 'tax/calculation/price_includes_tax';

    private const XML_PATH_TAX_INCLUDING = 'carriers/freeshipping/tax_including';

    /**
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig
    ) {
    }

    /**
     * Amount counted towards the threshold, in base currency.
     *
     * A cart rule that grants free shipping counts as reached: the method is then free
     * whatever the amount, so the threshold itself is returned.
     *
     * @param Quote $quote
     * @param float $threshold
     * @return float
     */
    public function getAmount(Quote $quote, float $threshold): float
    {
        $address = $quote->isVirtual() ? $quote->getBillingAddress() : $quote->getShippingAddress();
        $storeId = (int)$quote->getStoreId();

        $baseSubtotal = $this->scopeConfig->isSetFlag(
            self::XML_PATH_PRICE_INCLUDES_TAX,
            ScopeInterface::SCOPE_STORE,
            $storeId
        )
            ? (float)$address->getBaseSubtotalTotalInclTax()
            : (float)$address->getBaseSubtotal();
        $amount = $baseSubtotal + (float)$address->getBaseDiscountAmount();

        $withDiscountInclTax = (float)$address->getBaseSubtotalWithDiscount() + (float)$address->getBaseTaxAmount();
        if ($withDiscountInclTax
            && $this->scopeConfig->isSetFlag(self::XML_PATH_TAX_INCLUDING, ScopeInterface::SCOPE_STORE, $storeId)
        ) {
            $amount = $withDiscountInclTax;
        }

        if ($address->getFreeShipping()) {
            $amount = max($amount, $threshold);
        }

        return max(0.0, $amount);
    }
}
