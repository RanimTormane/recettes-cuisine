<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

// Un compte utilisateur qui peut se connecter au site.
// - UserInterface : "je suis un utilisateur" (Symfony sait lire mon identifiant et mes rôles)
// - PasswordAuthenticatedUserInterface : "je me connecte avec un mot de passe"
#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: '`user`')]   // "user" est un mot réservé en SQL : les ` ` évitent une erreur
#[UniqueEntity(fields: ['email'], message: 'Un compte existe déjà avec cet email.')]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // L'email sert d'identifiant pour se connecter : il doit être unique
    #[ORM\Column(length: 180, unique: true)]
    private ?string $email = null;

    // Les rôles de l'utilisateur, ex. ["ROLE_ADMIN"]. Enregistrés en JSON dans la base.
    /** @var list<string> */
    #[ORM\Column]
    private array $roles = [];

    // Le mot de passe HACHÉ (jamais le mot de passe en clair !)
    #[ORM\Column]
    private ?string $password = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;

        return $this;
    }

    // Ce que Symfony utilise pour reconnaître l'utilisateur : ici, son email
    public function getUserIdentifier(): string
    {
        return (string) $this->email;
    }

    // Tout utilisateur connecté a au moins le rôle ROLE_USER
    public function getRoles(): array
    {
        $roles = $this->roles;
        $roles[] = 'ROLE_USER';

        return array_values(array_unique($roles));
    }

    /** @param list<string> $roles */
    public function setRoles(array $roles): static
    {
        $this->roles = $roles;

        return $this;
    }

    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    // Exigée par UserInterface : servirait à effacer un mot de passe en clair gardé
    // temporairement dans l'objet. On n'en garde aucun, donc elle ne fait rien.
    public function eraseCredentials(): void
    {
    }
}
