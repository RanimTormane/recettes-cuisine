<?php

namespace App\Command;

use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

// Commande pour donner le rôle admin au tout premier admin (avant, personne ne peut le faire depuis le site).
// Utilisation :  php bin/console app:make-admin ranim.tormane@polytechnicien.tn
#[AsCommand(name: 'app:make-admin', description: 'Donne le rôle ROLE_ADMIN à un utilisateur')]
class MakeAdminCommand extends Command
{
    public function __construct(
        private UserRepository $userRepository,
        private EntityManagerInterface $em,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('email', InputArgument::REQUIRED, "L'email de l'utilisateur");
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $email = $input->getArgument('email');

        $user = $this->userRepository->findOneBy(['email' => $email]);
        if (!$user) {
            $io->error("Aucun utilisateur avec l'email $email.");

            return Command::FAILURE;
        }

        $user->setRoles(['ROLE_ADMIN']);
        $this->em->flush();

        $io->success("$email est maintenant administrateur.");

        return Command::SUCCESS;
    }
}
