<?php

namespace App\Entity;

use App\Repository\MenuRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

// Un Menu contient plusieurs Ingrédients (relation 1 → *)
#[ORM\Entity(repositoryClass: MenuRepository::class)]
class Menu
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    private ?string $titre = null;

    

    #[ORM\Column]
    private ?int $nbrCalories = null;

    // Un decimal est manipulé comme une chaîne en PHP (pas d'arrondi flottant)
    // $string? En PHP, les nombres à virgule (float) font parfois de petites erreurs d'arrondi : 0.1 + 0.2 donne 0.30000000000000004. 
    // Doctrine garde donc le prix sous forme de texte ("12.50") pour qu'il reste exact.
    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private ?string $price = null;

    // Champ image (type String) : adresse de l'image (lien CDN / internet)
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $image = null;

    /**
     * @var Collection<int, Ingredient>
     */
    //mappedBy: 'menu'  Ça veut dire : « pour trouver mes ingrédients, regarde l’étiquette menu collée sur chaque ingrédient ».
    #[ORM\OneToMany(targetEntity: Ingredient::class, mappedBy: 'menu')]
    //Collection : c'est une sorte de liste qui contient tous les ingrédients du menu.
    private Collection $ingredients;


    #[ORM\ManyToOne(inversedBy: 'menus')]
    private ?Category $category = null;

    public function __construct()
    {
        $this->ingredients = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitre(): ?string
    {
        return $this->titre;
    }

    public function setTitre(string $titre): static
    {
        $this->titre = $titre;

        return $this;
    }

  

    public function getNbrCalories(): ?int
    {
        return $this->nbrCalories;
    }

    public function setNbrCalories(int $nbrCalories): static
    {
        $this->nbrCalories = $nbrCalories;

        return $this;
    }

    public function getPrice(): ?string
    {
        return $this->price;
    }

    public function setPrice(string $price): static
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

    /**
     * @return Collection<int, Ingredient>
     */
    public function getIngredients(): Collection
    {
        return $this->ingredients;
    }

    public function addIngredient(Ingredient $ingredient): static
    {
        if (!$this->ingredients->contains($ingredient)) {
            $this->ingredients->add($ingredient);
            $ingredient->setMenu($this);
        }

        return $this;
    }

    public function removeIngredient(Ingredient $ingredient): static
    {
        $this->ingredients->removeElement($ingredient);

        return $this;
    }

    public function __toString(): string
    {
        return $this->titre ?? '';
    }

    public function getCategory(): ?Category
    {
        return $this->category;
    }

    public function setCategory(?Category $category): static
    {
        $this->category = $category;

        return $this;
    }
}
