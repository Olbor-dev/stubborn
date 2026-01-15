<?php

namespace App\Controller\Admin;

use App\Repository\ProductRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Entity\Product;
use App\Form\ProductType;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class ProductController extends AbstractController
{
    #[Route('/admin/products', name: 'app_admin_products')]
    public function index(
        ProductRepository $productRepository,
        Request $request,
        EntityManagerInterface $em,
    ): Response {
        // 🔹 Formulaire de création
        $newProduct = new Product();
        $newProduct->ensureStocks();

        $newForm = $this->createForm(ProductType::class, $newProduct, [
            'action' => $this->generateUrl('app_admin_products'),
            'method' => 'POST',
        ]);

        $newForm->handleRequest($request);

        if ($newForm->isSubmitted() && $newForm->isValid()) {

            // gestion image
            $imageFile = $newForm->get('image')->getData();
            if ($imageFile) {
                $filename = uniqid().'.'.$imageFile->guessExtension();
                $imageFile->move(
                    $this->getParameter('products_images_directory'),
                    $filename
                );
                $newProduct->setImage($filename);
            }

            $em->persist($newProduct);
            $em->flush();

            return $this->redirectToRoute('app_admin_products');
        }
        // 🔹 Liste des produits + formulaires inline
        $products = $productRepository->findAll();

        $forms = [];

        foreach ($products as $product) {

            $product->ensureStocks();

            $product->setStocks(
                $product->getStocksOrdered()
            );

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
    /*
    #[Route('/admin/product/new', name: 'app_admin_product_new')]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $product = new Product();
        $product->ensureStocks();
        $form = $this->createForm(ProductType::class, $product);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {

            // image upload ici (si tu veux je te le détaille)
            $em->persist($product);
            $em->flush();

            return $this->redirectToRoute('app_admin_products');
        }

        return $this->render('admin/product/form.html.twig', [
            'form' => $form,
        ]);
    }
   */

    #[Route('/admin/product/{id}/edit', name: 'app_admin_product_edit')]
    public function edit(
        Request $request,
        Product $product,
        EntityManagerInterface $em
    ): Response {
        $product->ensureStocks();
        $form = $this->createForm(ProductType::class, $product);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();

            return $this->redirectToRoute('app_admin_products');
        }

        return $this->render('admin/product/form.html.twig', [
            'form' => $form,
            'product' => $product,
        ]);
    }

    #[Route('/admin/product/{id}/delete', name: 'app_admin_product_delete', methods: ['POST'])]
    public function delete(
        Request $request,
        Product $product,
        EntityManagerInterface $em
    ): Response {
        if ($this->isCsrfTokenValid(
            'delete'.$product->getId(),
            $request->request->get('_token')
        )) {
            $em->remove($product);
            $em->flush();
        }

        return $this->redirectToRoute('app_admin_products');
    }

    // Pour formulaire en ligne dans la liste des produits
    #[Route('/admin/product/{id}/inline-update', name: 'app_admin_product_inline_update', methods: ['POST'])]
    public function inlineUpdate(
        Request $request,
        Product $product,
        EntityManagerInterface $em
    ): Response {
        $form = $this->createForm(ProductType::class, $product, [
            'csrf_protection' => true,
        ]);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {

            /** @var UploadedFile|null $imageFile */
            $imageFile = $form->get('image')->getData();

            if ($imageFile) {
                $newFilename = uniqid().'.'.$imageFile->guessExtension();

                $imageFile->move(
                    $this->getParameter('products_images_directory'),
                    $newFilename
                );

                $product->setImage($newFilename);
            }

            $em->flush();
        }

        return $this->redirectToRoute('app_admin_products');
    }
}
