<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use App\Entity\Category;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;


final class CategoryController extends AbstractController
{
    #[Route('/category', name: 'app_category_index')]
    public function index(EntityManagerInterface $em): Response
    // Le EntityManager est le service qui permet de communiquer avec la base de données.
    // le Repository est une classe qui permet de rechercher des objets dans la base de données.
    {    // findAll => On demande au Repository : « Cherche toutes les catégories dans la base de données. »
        $listCategory = $em->getRepository(Category::class)->findAll();
        return $this->render('category/index.html.twig', [
            //'categories' est le nom de la variable que l'on va utiliser dans le template Twig
            //'listCategory' est la variable PHP qui contient la liste des catégories recuperer depuis la BD 
           'categories' => $listCategory, 
        ]);
    }
//« Seuls les utilisateurs ayant le rôle ROLE_USER peuvent accéder à cette action. »
    #[IsGranted('ROLE_USER')]
    #[Route('/category/add', name:'app_category_add')]
    public function add(EntityManagerInterface $em, Request $request):Response
    {//On crée un nouvel objet Category, mais il n'est pas encore enregistré dans la base de données.
      $category = new category();
    
      //creation de formulaire d'jout dun categorie 
      //$this est un objet actuel de la classe AbstractController, qui est la classe parente de CategoryController.
      $form = $this->createFormBuilder($category)// -> Accéder à une méthode ou propriété d'un objet
        ->add('nom', TextType::class, ['label' => 'Nom :'])// :: Accéder à un élément appartenant à une classe
        ->add('description', TextType::class, ['label' => 'Description :'])
        
        ->getForm();
      $form->handleRequest($request);//récupère les informations envoyées par le navigateur et les associe aux champs de ton formulaire.

    // Vérifie si le formulaire a été soumis et si les données sont valides.
     if($form->isSubmitted()){
        $em->persist($category);//prepare to save on data base
        $em->flush();//save on data base
        $this->addFlash('success',"Catégorie ajoutée avec succées!");
        return $this->redirectToRoute('app_category_index');
     }

     return $this->render('category/add.html.twig',
     ["form"=>$form->createView()]
     );
    } 
    #[IsGranted('ROLE_USER')] 
    #[Route('/category/edit/{id}', name:'app_category_edit')]
    public function editCategory(EntityManagerInterface $em, Request $request ,int $id):Response
    {
     $category = $em->getRepository(category::class)->find($id);
           if (!$category) {
            throw $this->createNotFoundException('Catégorie introuvable !');
        }

      //creation de formulaire d'jout dun categorie 
      $form = $this->createFormBuilder($category)
        ->add('nom', TextType::class, ['label' => 'Nom :'])
        ->add('description', TextType::class, ['label' => 'Description :'])
        
        ->getForm();
      $form->handleRequest($request);

    
     if($form->isSubmitted()){
       
        $em->flush();//save on data base
        $this->addFlash('success',"Catégorie modifiée avec succées!");
        return $this->redirectToRoute('app_category_index');
     }

     return $this->render('category/edit.html.twig',
     ["form"=>$form->createView()]
     );}

    #[IsGranted('ROLE_USER')]
    #[Route('/category/delete/{id}', name:'app_category_delete')]
    public function deleteCategory(EntityManagerInterface $em, int $id): Response
    {
        $category = $em->getRepository(Category::class)->find($id);

        if (!$category) {
            throw $this->createNotFoundException('Catégorie introuvable !');
        }

        $em->remove($category);
        $em->flush();

        $this->addFlash('success', 'Catégorie supprimée avec succès !');

        return $this->redirectToRoute('app_category_index');
    }


     #[Route('/category/{id}', name: 'app_category_show')]
    public function show(EntityManagerInterface $em, int $id): Response
    {
        $category = $em->getRepository(Category::class)->find($id);
        if (!$category) {
            throw $this->createNotFoundException('Catégorie non trouvée');
        }
        return $this->render('category/show.html.twig', [
            'category' => $category
        ]);
    }
}
