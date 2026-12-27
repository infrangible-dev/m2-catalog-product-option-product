<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductOptionProduct\Test\Unit\Observer;

use Infrangible\CatalogProductOptionProduct\Helper\Data;
use Infrangible\CatalogProductOptionProduct\Observer\CatalogProductOptionPriceItemOptions;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Option;
use Magento\Framework\DataObject;
use Magento\Framework\Event\Observer;
use Magento\Quote\Model\Quote\Item;
use PHPUnit\Framework\TestCase;

/**
 * Tests the data of the options in the cart.
 */
class CatalogProductOptionPriceItemOptionsTest extends TestCase
{
    /**
     * The price of unattached options has the tax class of their product.
     *
     * @return void
     */
    public function testUnattachedOption(): void
    {
        $data = $this->executeObserver(true, '3');

        $this->assertSame(7.0, $data->getData('price'));
        $this->assertTrue($data->getData('display'));
        $this->assertFalse($data->getData('attached'));
        $this->assertSame('3', $data->getData('tax_class_id'));
    }

    /**
     * Products without a tax class are not taxed.
     *
     * @return void
     */
    public function testUnattachedOptionWithoutTaxClass(): void
    {
        $this->assertSame(0, $this->executeObserver(true, null)->getData('tax_class_id'));
    }

    /**
     * Attached options are taxed like the product of the cart item.
     *
     * @return void
     */
    public function testAttachedOption(): void
    {
        $data = $this->executeObserver(false, '3');

        $this->assertTrue($data->getData('attached'));
        $this->assertFalse($data->hasData('tax_class_id'));
    }

    /**
     * Executes the observer for an option with a product of the tax class.
     *
     * @param bool $unattached
     * @param string|null $taxClassId
     *
     * @return DataObject
     */
    private function executeObserver(bool $unattached, ?string $taxClassId): DataObject
    {
        $optionProduct = $this->createStub(Product::class);
        $optionProduct->method('getData')->willReturn($taxClassId);

        $helper = $this->createStub(Data::class);
        $helper->method('getProductOption')->willReturn($this->createStub(Option::class));
        $helper->method('getCartOptionPrice')->willReturn(7.0);
        $helper->method('isUnattached')->willReturn($unattached);
        $helper->method('getSelectedProduct')->willReturn($optionProduct);

        $item = $this->createStub(Item::class);
        $item->method('getProduct')->willReturn($this->createStub(Product::class));

        $data = new DataObject(['item' => $item, 'option_id' => 1]);

        (new CatalogProductOptionPriceItemOptions($helper))->execute(new Observer(['data' => $data]));

        return $data;
    }
}
