<?php

namespace App\Controller\Admin;

use App\Entity\Product;
use App\Form\ProductType;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin')]
final class ProductController extends AbstractController
{
    #[Route('/products', name: 'app_admin_products')]
    public function index(
        ProductRepository $productRepository,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        /* ======================
           Création nouveau produit
           ====================== */
        $newProduct = new Product();
        $newProduct->ensureStocks();

        $newForm = $this->createForm(ProductType::class, $newProduct, [
            'with_featured' => false,
        ]);
        $newForm->handleRequest($request);

      
        if ($newForm->isSubmitted() && $newForm->isValid()) {
            $this->handleImageUpload($newForm, $newProduct);
            
            $em->persist($newProduct);
            $em->flush();

            $this->addFlash('error', 'Produit ajouté avec succès.');
            return $this->redirectToRoute('app_admin_products');
        }

        /* ======================
           Liste produits + forms inline
           ====================== */
        $products = $productRepository->findAllOrderedForAdmin();
        $forms = [];

        foreach ($products as $product) {
            $product->ensureStocks();

            $forms[$product->getId()] = $this->createForm(
                ProductType::class,
                $product,
                [
                    'action' => $this->generateUrl(
                        'app_admin_product_inline_update',
                        ['id' => $product->getId()]
                    ),
                    'method' => 'POST',
                ]
            )->createView();
        }

        return $this->render('admin/product/index.html.twig', [
            'products' => $products,
            'forms' => $forms,
            'newForm' => $newForm->createView(),
        ]);
    }

    /* ======================
       Inline update
       ====================== */
    #[Route('/product/{id}/inline-update', name: 'app_admin_product_inline_update', methods: ['POST'])]
    public function inlineUpdate(
        Request $request,
        Product $product,
        EntityManagerInterface $em,
        ProductRepository $productRepository
    ): Response {
        $product->ensureStocks();

        $form = $this->createForm(ProductType::class, $product);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // limite 3 produits mis en avant
            if ($product->isFeatured()) {
                $count = $productRepository->countFeaturedExcept($product->getId());
                if ($count >= 3) {
                    $product->setFeatured(false);
                    $this->addFlash('error', 'Vous ne pouvez mettre en avant que 3 produits maximum.');
                    return $this->redirectToRoute('app_admin_products');
                }
            }

            $this->handleImageUpload($form, $product);
            $em->flush();
        }

        return $this->redirectToRoute('app_admin_products');
    }

    /* ======================
       Suppression
       ====================== */
    #[Route('/product/{id}/delete', name: 'app_admin_product_delete', methods: ['POST'])]
    public function delete(
        Request $request,
        Product $product,
        EntityManagerInterface $em
    ): Response {
        if ($this->isCsrfTokenValid(
            'delete' . $product->getId(),
            $request->request->get('_token')
        )) {
            $em->remove($product);
            $em->flush();
        }

        return $this->redirectToRoute('app_admin_products');
    }

    /* ======================
       Upload image (factorisé)
       ====================== */
    private function handleImageUpload($form, Product $product): void
    {
        /** @var UploadedFile|null $imageFile */
        $imageFile = $form->get('image')->getData();

        if (!$imageFile) {
            return;
        }

        $filename = uniqid() . '.' . $imageFile->guessExtension();

        $imageFile->move(
            $this->getParameter('products_images_directory'),
            $filename
        );

        $product->setImage($filename);
    }
}
