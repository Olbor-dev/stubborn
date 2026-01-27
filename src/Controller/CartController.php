<?php

namespace App\Controller;

use App\Entity\Product;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Attribute\Route;

class CartController extends AbstractController
{
    #[Route('/cart', name: 'app_cart_index', methods: ['GET'])]
    public function index(SessionInterface $session, EntityManagerInterface $em): Response
    {
        $cart = $session->get('cart', []);
        $items = [];
        $total = 0;

        foreach ($cart as $line) {
            $product = $em->getRepository(Product::class)->find($line['productId']);
            if (!$product) {
                continue;
            }

            $lineTotal = $product->getPrice() * $line['qty'];
            $total += $lineTotal;

            $items[] = [
                'key' => $line['key'],
                'product' => $product,
                'size' => $line['size'],
                'qty' => $line['qty'],
                'lineTotal' => $lineTotal,
            ];
        }

        return $this->render('cart/index.html.twig', [
            'items' => $items,
            'total' => $total,
        ]);
    }

    #[Route('/cart/add/{id}', name: 'app_cart_add', methods: ['POST'])]
    public function add(Product $product, Request $request, SessionInterface $session): Response
    {
        $size = (string) $request->request->get('size', '');

        if ($size === '') {
            $this->addFlash('error', 'Veuillez sélectionner une taille.');
            return $this->redirectToRoute('app_product', ['id' => $product->getId()]);
        }

        $cart = $session->get('cart', []);

        // clé unique : produit + taille
        $key = $product->getId() . '_' . $size;

        if (!isset($cart[$key])) {
            $cart[$key] = [
                'key' => $key,
                'productId' => $product->getId(),
                'size' => $size,
                'qty' => 0,
            ];
        }

        // 👉 chaque ajout = +1
        $cart[$key]['qty']++;

        $session->set('cart', $cart);

        $this->addFlash('success', 'Produit ajouté au panier !');

        return $this->redirectToRoute('app_cart_index');
    }

    #[Route('/cart/remove/{key}', name: 'app_cart_remove', methods: ['POST'])]
    public function remove(string $key, SessionInterface $session): Response
    {
        $cart = $session->get('cart', []);

        unset($cart[$key]);

        $session->set('cart', $cart);

        $this->addFlash('success', 'Produit supprimé du panier.');
        return $this->redirectToRoute('app_cart_index');
    }

    #[Route('/cart/clear', name: 'app_cart_clear', methods: ['POST'])]
    public function clear(SessionInterface $session): Response
    {
        $session->remove('cart');

        $this->addFlash('success', 'Panier vidé.');
        return $this->redirectToRoute('app_cart_index');
    }
}
