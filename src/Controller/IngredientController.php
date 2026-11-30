<?php

namespace App\Controller;

use App\Entity\Ingredient;
use App\Entity\Menu;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\NotNull;
use Symfony\Component\Validator\Constraints\Positive;
use Symfony\Component\Validator\Constraints\PositiveOrZero;

// Projet 5 : actions demandées pour Ingrédient → Ajouter (add), show
class IngredientController extends AbstractController
{
    // Symfony fournit l'EntityManager : c'est lui qui écrit dans la base
    public function __construct(private EntityManagerInterface $em)
    {
    }

    // Liste des ingrédients
    #[Route('/ingredient/', name: 'app_ingredient_index')]
    public function index(): Response
    {
        return $this->render('ingredient/index.html.twig', [
            'ingredients' => $this->em->getRepository(Ingredient::class)->findBy([], ['libelle' => 'ASC']),
        ]);
    }

    // Ajouter un ingrédient (on peut présélectionner le menu : /ingredient/add?menu=3)
    #[Route('/ingredient/add', name: 'app_ingredient_add', methods: ['GET', 'POST'])]
    public function add(Request $request): Response
    {
        $ingredient = new Ingredient();

        $menuId = $request->query->getInt('menu');
        if ($menuId > 0 && $menu = $this->em->find(Menu::class, $menuId)) {
            $ingredient->setMenu($menu);
        }

        return $this->submit($request, $this->ingredientForm($ingredient), $ingredient, 'ingredient/new.html.twig');
    }

    // Afficher un ingrédient
    #[Route('/ingredient/{id}', name: 'app_ingredient_show', requirements: ['id' => '\d+'])]
    public function show(int $id): Response
    {
        return $this->render('ingredient/show.html.twig', ['ingredient' => $this->find($id)]);
    }

    // Modifier un ingrédient
    #[Route('/ingredient/{id}/edit', name: 'app_ingredient_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Request $request, int $id): Response
    {
        $ingredient = $this->find($id);

        return $this->submit($request, $this->ingredientForm($ingredient), $ingredient, 'ingredient/edit.html.twig');
    }

    // Supprimer un ingrédient (POST + jeton CSRF)
    #[Route('/ingredient/{id}/delete', name: 'app_ingredient_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Request $request, int $id): Response
    {
        $ingredient = $this->find($id);

        if ($this->isCsrfTokenValid('delete'.$id, (string) $request->request->get('_token'))) {
            $this->em->remove($ingredient);
            $this->em->flush();
            $this->addFlash('success', 'Ingrédient supprimé.');
        }

        return $this->redirectToRoute('app_ingredient_index');
    }

    // ===== Outils =====

    // Cherche un ingrédient par son id, sinon erreur 404
    private function find(int $id): Ingredient
    {
        return $this->em->find(Ingredient::class, $id) ?? throw $this->createNotFoundException('Ingrédient introuvable.');
    }

    // Formulaire d'ingrédient : les champs correspondent aux propriétés de l'entité Ingredient
    private function ingredientForm(Ingredient $ingredient): FormInterface
    {
        return $this->createFormBuilder($ingredient)
            ->add('libelle', TextType::class, [
                'label' => 'Libellé',
                'empty_data' => '',
                'constraints' => [new NotBlank(message: 'Le libellé est obligatoire.')],
            ])
            ->add('quantite', IntegerType::class, [
                'label' => 'Quantité',
                'attr' => ['min' => 1],
                'constraints' => [new NotNull(message: 'Indiquez la quantité.'), new Positive()],
            ])
            ->add('cout', NumberType::class, [
                'label' => 'Coût',
                'input' => 'string',   // decimal → chaîne
                'scale' => 2,
                'html5' => true,
                'attr' => ['step' => '0.01', 'min' => 0],
                'constraints' => [new NotBlank(message: 'Indiquez le coût.'), new PositiveOrZero()],
            ])
            ->add('menu', EntityType::class, [
                'class' => Menu::class,
                'choice_label' => 'titre',
                'label' => 'Menu',
                'placeholder' => 'Choisir un menu',
                'constraints' => [new NotNull(message: 'Choisissez un menu.')],
            ])
            ->getForm();
    }

    // Traite le formulaire : si valide, INSERT (ou UPDATE) dans la base, puis redirection
    private function submit(Request $request, FormInterface $form, Ingredient $ingredient, string $template): Response
    {
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->persist($ingredient);   // "suis cet objet" (sans effet s'il vient déjà de la base)
            $this->em->flush();                // exécute vraiment le INSERT / UPDATE SQL
            $this->addFlash('success', 'Ingrédient enregistré.');

            return $this->redirectToRoute('app_ingredient_show', ['id' => $ingredient->getId()]);
        }

        return $this->render($template, ['form' => $form]);
    }
}
