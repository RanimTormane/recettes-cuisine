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
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

// Projet 5 : actions demandées pour Ingrédient → Ajouter (add), show
final class IngredientController extends AbstractController
{
    //entity manager :manupulation des donneer insert update delete select
    //ou bien tu a  besoin just pour selectionner les donneer select on utilise la repository

    // /ingredient => liste de tous les ingrédients
    #[Route('/ingredient/', name: 'app_ingredient_index')]
    public function index(EntityManagerInterface $em): Response
    {
        $listIngredients = $em->getRepository(Ingredient::class)->findAll();

        return $this->render('ingredient/index.html.twig', [
            'ingredients' => $listIngredients,
        ]);
    }

    // Ajouter un ingrédient
    // (depuis la page d'un menu, l'adresse est /ingredient/add?menu=3 : le menu 3 est déjà choisi)
    #[IsGranted('ROLE_USER')]   // il faut être connecté
    #[Route('/ingredient/add', name: 'app_ingredient_add')]
    public function add(Request $request, EntityManagerInterface $em): Response
    {
        $ingredient = new Ingredient();

        $idMenu = $request->query->get('menu');
        if ($idMenu) {
            $ingredient->setMenu($em->getRepository(Menu::class)->find($idMenu));
        }

        // création du formulaire
        $form = $this->createFormBuilder($ingredient)
            ->add('libelle', TextType::class, ['label' => 'Libellé :'])
            ->add('quantite', IntegerType::class, ['label' => 'Quantité :'])
            ->add('cout', NumberType::class, ['label' => 'Coût :', 'input' => 'string', 'scale' => 2])
            ->add('menu', EntityType::class, [
                'class' => Menu::class,
                'choice_label' => 'titre',
                'label' => 'Menu :',
            ])
            ->getForm();

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($ingredient);
            $em->flush();   // save to database
            $this->addFlash('success', 'Ingrédient ajouté avec succès !');

            return $this->redirectToRoute('app_ingredient_show', ['id' => $ingredient->getId()]);
        }

        return $this->render('ingredient/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    // /ingredient/5 => détail de l'ingrédient numéro 5
    #[Route('/ingredient/{id}', name: 'app_ingredient_show', requirements: ['id' => '\d+'])]
    public function show(int $id, EntityManagerInterface $em): Response
    {
        $ingredient = $em->getRepository(Ingredient::class)->find($id);

        if (!$ingredient) {
            throw $this->createNotFoundException('Ingrédient introuvable !');
        }

        return $this->render('ingredient/show.html.twig', [
            'ingredient' => $ingredient,
        ]);
    }

    // Modifier un ingrédient
    #[IsGranted('ROLE_USER')]   // il faut être connecté
    #[Route('/ingredient/{id}/edit', name: 'app_ingredient_edit', requirements: ['id' => '\d+'])]
    public function edit(int $id, Request $request, EntityManagerInterface $em): Response
    {
        $ingredient = $em->getRepository(Ingredient::class)->find($id);

        if (!$ingredient) {
            throw $this->createNotFoundException('Ingrédient introuvable !');
        }

        $form = $this->createFormBuilder($ingredient)
            ->add('libelle', TextType::class, ['label' => 'Libellé :'])
            ->add('quantite', IntegerType::class, ['label' => 'Quantité :'])
            ->add('cout', NumberType::class, ['label' => 'Coût :', 'input' => 'string', 'scale' => 2])
            ->add('menu', EntityType::class, [
                'class' => Menu::class,
                'choice_label' => 'titre',
                'label' => 'Menu :',
            ])
            ->getForm();

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // pas besoin de persist() : l'ingrédient vient déjà de la base
            $em->flush();
            $this->addFlash('success', 'Ingrédient modifié avec succès !');

            return $this->redirectToRoute('app_ingredient_show', ['id' => $ingredient->getId()]);
        }

        return $this->render('ingredient/edit.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    // Supprimer un ingrédient
    #[IsGranted('ROLE_USER')]   // il faut être connecté
    #[Route('/ingredient/{id}/delete', name: 'app_ingredient_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(int $id, Request $request, EntityManagerInterface $em): Response
    {
        $ingredient = $em->getRepository(Ingredient::class)->find($id);

        // jeton de sécurité envoyé par le bouton "Supprimer"
        if ($ingredient && $this->isCsrfTokenValid('delete'.$id, $request->request->get('_token'))) {
            $em->remove($ingredient);
            $em->flush();
            $this->addFlash('success', 'Ingrédient supprimé avec succès !');
        }

        return $this->redirectToRoute('app_ingredient_index');
    }
}
