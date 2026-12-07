<?php

namespace App\Controller;

use App\Entity\Menu;
use App\Entity\Category;
use App\Repository\MenuRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

// Projet 5 : actions demandées pour Menu → addM, editAll, delete
final class MenuController extends AbstractController
{
    // Les types de menu proposés dans le formulaire et dans le filtre
    

    // /menu => liste des menus
    //   /menu/?q=cous     => seulement les menus dont le titre contient "cous"
    //   /menu/?category=4 => seulement une catégorie (utilisé par la recherche de la page d'accueil)
    #[Route('/menu/', name: 'app_menu_index')]
    public function index(Request $request, MenuRepository $menuRepository): Response
    {
        // 1) On lit ce que l'utilisateur a tapé (le champ name="q" du formulaire)
        $motCle = trim((string) $request->query->get('q'));

        // 2) On lit la catégorie si elle est dans l'adresse (sinon null)
        $idCategory = $request->query->getInt('category') ?: null;

        // 3) Le repository fait la recherche dans la base (voir MenuRepository::rechercher)
        $listMenus = $menuRepository->rechercher($motCle, $idCategory);

        return $this->render('menu/index.html.twig', [
            'menus' => $listMenus,
            'q' => $motCle,   // pour réafficher le mot dans le champ après la recherche
        ]);
    }

    // Ajouter un menu
    #[IsGranted('ROLE_USER')]   // il faut être connecté
    #[Route('/menu/add', name: 'app_menu_add')]
    public function addM(Request $request, EntityManagerInterface $em): Response
    {
        $menu = new Menu();
        
    $idCategory = $request->query->get('category');
     if ($idCategory) {
            $menu->setCategory($em->getRepository(Category::class)->find($idCategory));
        }
        // création du formulaire
        $form = $this->createFormBuilder($menu)
            ->add('titre', TextType::class, ['label' => 'Titre :'])

         ->add('category', EntityType::class, [
            'class' => Category::class,
            'choice_label' => 'nom',
            'placeholder' => 'Choisir une catégorie',
            'label' => 'Catégorie :'
        ])
            ->add('nbrCalories', IntegerType::class, ['label' => 'Nombre de calories :'])
            ->add('price', NumberType::class, ['label' => 'Prix :', 'input' => 'string', 'scale' => 2])
            ->add('image', TextType::class, ['label' => "Lien de l'image :", 'required' => false])
            ->getForm();

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            //em : entity manager
            $em->persist($menu);
            $em->flush();   // save to database
            $this->addFlash('success', 'Menu ajouté avec succès !');

            return $this->redirectToRoute('app_menu_index');
        }

        return $this->render('menu/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    // /menu/3 => détail du menu numéro 3 et ses ingrédients
    // Le paramètre requirements : l'id doit être un nombre entier (regex \d+)
    // \d veut dire un chiffre (0 à 9) ;
    // + veut dire un ou plusieurs.
    #[Route('/menu/{id}', name: 'app_menu_show', requirements: ['id' => '\d+'])]
    public function show(int $id, EntityManagerInterface $em): Response
    {
        $menu = $em->getRepository(Menu::class)->find($id);

        if (!$menu) {
            throw $this->createNotFoundException('Menu introuvable !');
        }

        return $this->render('menu/show.html.twig', [
            'menu' => $menu,
        ]);
    }

    // Modifier tous les champs d'un menu
    //formulaire on doit utiliser post (api post ) pour modifier les données
    #[IsGranted('ROLE_USER')]   // il faut être connecté
    #[Route('/menu/{id}/edit', name: 'app_menu_edit', requirements: ['id' => '\d+'])]
    public function editAll(int $id, Request $request, EntityManagerInterface $em): Response
    {
        // on récupère le menu à modifier
        $menu = $em->getRepository(Menu::class)->find($id);

        if (!$menu) {
            throw $this->createNotFoundException('Menu introuvable !');
        }

        // même formulaire que pour l'ajout, mais rempli avec les données du menu
        $form = $this->createFormBuilder($menu)
            ->add('titre', TextType::class, ['label' => 'Titre :'])
            ->add('category', EntityType::class, [
            'class' => Category::class,
            'choice_label' => 'nom',
            'placeholder' => 'Choisir une catégorie',
            'label' => 'Catégorie :'
        ])
            ->add('nbrCalories', IntegerType::class, ['label' => 'Nombre de calories :'])
            ->add('price', NumberType::class, ['label' => 'Prix :', 'input' => 'string', 'scale' => 2])
            ->add('image', TextType::class, ['label' => "Lien de l'image :", 'required' => false])
            ->getForm();

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // pas besoin de persist() : le menu vient déjà de la base
            $em->flush();
            $this->addFlash('success', 'Menu modifié avec succès !');

            return $this->redirectToRoute('app_menu_index');
        }

        return $this->render('menu/edit.html.twig', [
            'form' => $form->createView(),
            'menu' => $menu,
        ]);
    }

    // Supprimer un menu
    #[IsGranted('ROLE_USER')]   // il faut être connecté
    #[Route('/menu/{id}/delete', name: 'app_menu_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(int $id, Request $request, EntityManagerInterface $em): Response
    {
        $menu = $em->getRepository(Menu::class)->find($id);

        // jeton de sécurité envoyé par le bouton "Supprimer"
        if ($menu && $this->isCsrfTokenValid('delete'.$id, $request->request->get('_token'))) {
            // un menu qui contient encore des ingrédients ne peut pas être supprimé
            if (count($menu->getIngredients()) > 0) {
                $this->addFlash('danger', 'Suppression impossible : ce menu contient encore des ingrédients.');
            } else {
                $em->remove($menu);
                $em->flush();
                $this->addFlash('success', 'Menu supprimé avec succès !');
            }
        }

        return $this->redirectToRoute('app_menu_index');
    }
}
