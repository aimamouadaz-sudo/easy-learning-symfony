<?php

namespace App\Command;

use App\Entity\Course;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:create-demo-course',
    description: 'Add a demo course to the database',
)]
class CreateDemoCourseCommand
{
    public function __invoke(
        SymfonyStyle $io,
        EntityManagerInterface $entityManager,
    ): int {
        $course = new Course();

        $course->setTitle('Symfony 8 pour débutants');
        $course->setPrice(50);
        $course->setDescription('Une formation pour apprendre Symfony 8 pas à pas.');
        $course->setSlug('symfony-8-pour-debutants');

        $entityManager->persist($course);
        $entityManager->flush();

        $io->success('Le cours de démonstration a été ajouté !');

        return Command::SUCCESS;
    }
}
