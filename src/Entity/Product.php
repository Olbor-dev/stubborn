<?php

namespace App\Entity;

use App\Repository\ProductRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;

#[ORM\Entity(repositoryClass: ProductRepository::class)]
#[UniqueEntity(
    fields: ['name'],
    message: 'Un produit avec ce nom existe déjà.')]
class Product
{
    public const SIZES = ['XS', 'S', 'M', 'L', 'XL'];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255, unique: true)]
    private ?string $name = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private ?string $price = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $image = null;

    #[ORM\OneToMany(
        mappedBy: 'product',
        targetEntity: ProductStock::class,
        cascade: ['persist', 'remove'],
        orphanRemoval: true
    )]
    #[ORM\OrderBy(['position' => 'ASC'])]
    private Collection $stocks;

    #[ORM\Column(type: 'boolean')]
    private bool $featured = false;

    public function isFeatured(): bool
    {
        return $this->featured;
    }

    public function setFeatured(bool $featured): self
    {
        $this->featured = $featured;

        return $this;
    }

    public function __construct()
    {
        $this->stocks = new ArrayCollection();
    }

    /* =======================
       Stocks management
       ======================= */

    public function ensureStocks(): void
    {
        foreach (self::SIZES as $position => $size) {
            if (!$this->hasStockForSize($size)) {
                $stock = new ProductStock();
                $stock->setSize($size);
                $stock->setPosition($position);
                $stock->setStock(0);
                $this->addStock($stock);
            }
        }
    }

    private function hasStockForSize(string $size): bool
    {
        foreach ($this->stocks as $stock) {
            if ($stock->getSize() === $size) {
                return true;
            }
        }

        return false;
    }

    public function addStock(ProductStock $stock): self
    {
        if (!$this->stocks->contains($stock)) {
            $this->stocks->add($stock);
            $stock->setProduct($this);
        }

        return $this;
    }

    public function removeStock(ProductStock $stock): self
    {
        if ($this->stocks->removeElement($stock)) {
            $stock->setProduct(null);
        }

        return $this;
    }

    public function getStocks(): Collection
    {
        return $this->stocks;
    }

    /* =======================
       Getters / setters
       ======================= */

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;
        return $this;
    }

    public function getPrice(): ?string
    {
        return $this->price;
    }

    public function setPrice(?string $price): self
    {
        $this->price = $price;
        return $this;
    }

    public function getImage(): ?string
    {
        return $this->image;
    }

    public function setImage(?string $image): self
    {
        $this->image = $image;
        return $this;
    }
}
