<?php

namespace App\Form;

//use Doctrine\DBAL\Types\TextType;

use App\Entity\Product;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ProductType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nom',
            ])
            ->add('price', MoneyType::class, [
                'label' => 'Prix (€)',
                'currency' => false,
            ])
            ->add('image', FileType::class, [
                'label' => 'Image du produit',
                'mapped' => false,
                'required' => false,
            ])
            ->add('stocks', CollectionType::class, [
                'label' => 'Stock ',
                'entry_type' => ProductStockType::class,
                'allow_add' => true,
                'allow_delete' => true,
                'by_reference' => false,
            ])
            ;
        if ($options['with_featured']) {
            $builder->add('featured', CheckboxType::class, [
                'required' => false,
                'label' => 'Mettre en avant (max 3)',
            ]);
        }

    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            // Configure your form options here
            'data_class' => Product::class,
            'with_featured' => true,
        ]);
    }
}
