<?php

namespace App\Controller;

use App\Service\StripeCartBuilder;
use Stripe\Stripe;
use Stripe\Checkout\Session as CheckoutSession;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\Attribute\Route;

final class CheckoutController extends AbstractController
{
    public function __construct(
        private readonly string $stripeSecretKey,
        private readonly StripeCartBuilder $stripeCartBuilder,
    ) {}

    #[Route('/checkout/start', name: 'app_checkout_start', methods: ['POST'])]
    public function start(Request $request): RedirectResponse
    {
        $cart = $request->getSession()->get('cart', []);
        if (!$cart) {
            $this->addFlash('warning', 'Votre panier est vide.');
            return $this->redirectToRoute('app_cart_index');
        }

        $lineItems = $this->stripeCartBuilder->buildLineItems($cart, 'eur');
        if (!$lineItems) {
            $this->addFlash('warning', 'Panier invalide (produits manquants).');
            return $this->redirectToRoute('app_cart_index');
        }

        Stripe::setApiKey($this->stripeSecretKey);

        $session = CheckoutSession::create([
            'mode' => 'payment',
            'line_items' => $lineItems,
            'success_url' => $this->generateUrl('app_checkout_success', [], UrlGeneratorInterface::ABSOLUTE_URL) . '?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url'  => $this->generateUrl('app_cart_index', [], UrlGeneratorInterface::ABSOLUTE_URL),

            // petit fingerprint utile (debug)
            'metadata' => [
                'cart_key_count' => (string) count($cart),
            ],
        ]);

        // on garde l’id en session
        $request->getSession()->set('stripe_checkout_session_id', $session->id);

        return new RedirectResponse($session->url, 303);
    }

    #[Route('/checkout/success', name: 'app_checkout_success', methods: ['GET'])]
    public function success(Request $request): Response
    {
        // Version “starter”: on vide le panier à l'arrivée sur success.
        // (En version pro: on attend le webhook pour confirmer et créer une Order.)
        $request->getSession()->remove('cart');

        return $this->render('checkout/success.html.twig');
    }
}
