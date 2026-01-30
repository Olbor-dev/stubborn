<?php

namespace App\Service;

use App\Entity\Product;
use Doctrine\ORM\EntityManagerInterface;

final class StripeCartBuilder
{
    public function __construct(private readonly EntityManagerInterface $em) {}

    /**
     * $cart = session('cart') (tableau indexé par key)
     * Retourne line_items Stripe Checkout.
     */
    public function buildLineItems(array $cart, string $currency = 'eur'): array
    {
        $lineItems = [];

        foreach ($cart as $line) {
            $productId = (int) ($line['productId'] ?? 0);
            $qty = max(1, (int) ($line['qty'] ?? 1));
            $size = (string) ($line['size'] ?? '');

            /** @var Product|null $product */
            $product = $this->em->getRepository(Product::class)->find($productId);
            if (!$product) {
                continue;
            }

            $unitAmount = $this->eurosDecimalToCents($product->getPrice()); // int
            if ($unitAmount <= 0) {
                continue;
            }

            $name = $product->getName();
            if ($size !== '') {
                $name .= ' (Taille ' . $size . ')';
            }

            $lineItems[] = [
                'quantity' => $qty,
                'price_data' => [
                    'currency' => $currency,
                    'unit_amount' => $unitAmount,
                    'product_data' => [
                        'name' => $name,
                    ],
                ],
            ];
        }

        return $lineItems;
    }

    /**
     * Convertit "19.90" ou "19,90" => 1990 (centimes)
     * Sans passer par float.
     */
    private function eurosDecimalToCents(?string $price): int
    {
        if ($price === null || $price === '') {
            return 0;
        }

        $normalized = str_replace(',', '.', $price);

        if (!str_contains($normalized, '.')) {
            return ((int) $normalized) * 100;
        }

        [$euros, $dec] = explode('.', $normalized, 2);
        $dec = substr(str_pad($dec, 2, '0'), 0, 2);

        return ((int) $euros) * 100 + (int) $dec;
    }
}
