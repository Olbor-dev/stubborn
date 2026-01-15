<?php

namespace App\Entity;

use App\Repository\ProductRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\ProductStock;

#[ORM\Entity(repositoryClass: ProductRepository::class)]
class Product
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $name = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private ?string $price;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $image = null;

    #[ORM\OneToMany(mappedBy: 'product', targetEntity: ProductStock::class, cascade: ['persist', 'remove'])]
    private Collection $stocks;

    public const SIZES = ['XS', 'S', 'M', 'L', 'XL'];

    public function __construct()
    {
        $this->stocks = new ArrayCollection();
    }

    public function getStocks(): Collection
    {
        return $this->stocks;
    }

    public function addStock(ProductStock $stock): static
    {
        if (!$this->stocks->contains($stock)) {
            $this->stocks->add($stock);
            $stock->setProduct($this);
        }

        return $this;
    }

    public function getStocksOrdered(): Collection
    {
        $ordered = new ArrayCollection();

        foreach (self::SIZES as $size) {
            foreach ($this->stocks as $stock) {
                if ($stock->getSize() === $size) {
                    $ordered->add($stock);
                    break;
                }
            }
        }

        return $ordered;
    }

    public function setStocks(Collection $stocks): self
    {
        $this->stocks = $stocks;
        return $this;
    }

    public function removeStock(ProductStock $stock): static
    {
        if ($this->stocks->removeElement($stock)) {
            if ($stock->getProduct() === $this) {
                $stock->setProduct(null);
            }
        }

        return $this;
    }

    public function ensureStocks(): void
    {
        foreach (self::SIZES as $size) {
            $exists = false;

            foreach ($this->stocks as $stock) {
                if ($stock->getSize() === $size) {
                    $exists = true;
                    break;
                }
            }

            if (!$exists) {
                $stock = new ProductStock();
                $stock->setSize($size);
                $stock->setStock(0);
                $stock->setProduct($this);

                $this->stocks->add($stock);
            }
        }
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getPrice(): ?string
    {
        return $this->price;
    }

    public function setPrice(?string $price): static
    {
        $this->price = $price;

        return $this;
    }

    public function getImage(): ?string
    {
        return $this->image;
    }

    public function setImage(?string $image): static
    {
        $this->image = $image;
        return $this;
    }
}
