<?php
/**
 * @package   Webcode_FreeShippingReminder
 * @copyright Copyright © 2026 Webcode (https://webcode.bg/)
 * @license   https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */
declare(strict_types=1);

namespace Webcode\FreeShippingReminder\ViewModel;

use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Webcode\FreeShippingReminder\Model\CarrierSubtotal;

/**
 * Server-side counterpart of the mini cart's Knockout reminder, for markup rendered over AJAX.
 *
 * Same amount (CarrierSubtotal, the customer-data `free_shipping_amount`) and same rules
 * as js/view/free-shipping-reminder, so both always agree.
 */
class CartProgress implements ArgumentInterface
{
    /**
     * @var float|null
     */
    private ?float $subtotal = null;

    /**
     * @param FreeShipping $freeShipping
     * @param CheckoutSession $checkoutSession
     * @param PriceCurrencyInterface $priceCurrency
     * @param CarrierSubtotal $carrierSubtotal
     */
    public function __construct(
        private readonly FreeShipping $freeShipping,
        private readonly CheckoutSession $checkoutSession,
        private readonly PriceCurrencyInterface $priceCurrency,
        private readonly CarrierSubtotal $carrierSubtotal
    ) {
    }

    /**
     * The reminder is active, the cart has items and the threshold is not reached yet.
     *
     * @return bool
     */
    public function isVisible(): bool
    {
        return $this->freeShipping->isActive()
            && (float)$this->checkoutSession->getQuote()->getItemsQty() > 0
            && $this->getSubtotal() < $this->freeShipping->getSubtotalThreshold();
    }

    /**
     * How much of the threshold is reached, 0–100.
     *
     * @return float
     */
    public function getPercentage(): float
    {
        $threshold = $this->freeShipping->getSubtotalThreshold();

        return $threshold > 0 ? min(100.0, round($this->getSubtotal() * 100 / $threshold, 2)) : 0.0;
    }

    /**
     * The configured (or default, translated) text with the remaining amount; HTML is allowed in it.
     *
     * @return string
     */
    public function getMessage(): string
    {
        $remaining = max(0.0, $this->freeShipping->getSubtotalThreshold() - $this->getSubtotal());
        $price = $this->format($remaining);
        $message = $this->freeShipping->getMessage();

        return $message !== ''
            ? str_replace('%1', $price, $message)
            : (string)__('You only have %1 left for free delivery', $price);
    }

    /**
     * Formatted amount counted towards the threshold (after the discount, see CarrierSubtotal).
     *
     * @return string
     */
    public function getFormattedSubtotal(): string
    {
        return $this->format($this->getSubtotal());
    }

    /**
     * Formatted threshold.
     *
     * @return string
     */
    public function getFormattedThreshold(): string
    {
        return $this->format($this->freeShipping->getSubtotalThreshold());
    }

    /**
     * Amount counted towards the threshold, as customer-data's free_shipping_amount.
     *
     * @return float
     */
    private function getSubtotal(): float
    {
        if ($this->subtotal === null) {
            $this->subtotal = $this->carrierSubtotal->getAmount(
                $this->checkoutSession->getQuote(),
                $this->freeShipping->getSubtotalThreshold()
            );
        }

        return $this->subtotal;
    }

    /**
     * Format an amount without the price container.
     *
     * @param float $amount
     * @return string
     */
    private function format(float $amount): string
    {
        return (string)$this->priceCurrency->format($amount, false);
    }
}
