<?php

namespace App\Controller\Admin;

use App\Entity\User;
use App\Form\RegistrationFormType;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
#[Route('/admin/users')]
final class AdminUserController extends AbstractController
{
    #[Route('', name: 'app_admin_user_index', methods: ['GET'])]
    public function index(
        Request $request,
        UserRepository $userRepository
    ): Response {
        $page = max(1, $request->query->getInt('page', 1));
        $limit = 10;

        $totalUsers = $userRepository->count([]);
        $totalPages = max(1, (int) ceil($totalUsers / $limit));

        if ($page > $totalPages) {
            return $this->redirectToRoute('app_admin_user_index', [
                'page' => $totalPages,
            ]);
        }

        $users = $userRepository->createQueryBuilder('u')
            ->orderBy('u.id', 'DESC')
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        return $this->render('admin/user/adminuser.html.twig', [
            'users' => $users,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'totalUsers' => $totalUsers,
        ]);
    }

    #[Route('/{id}/toggle-role', name: 'app_admin_user_toggle_role', methods: ['POST'])]
    public function toggleRole(
        User $user,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        if (!$this->isCsrfTokenValid(
            'role-' . $user->getId(),
            $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException('Token CSRF invalide.');
        }

        if ($this->getUser() === $user) {
            $this->addFlash('danger', 'Vous ne pouvez pas modifier votre propre rôle.');
            return $this->redirectToRoute('app_admin_user_index');
        }

        if (in_array('ROLE_ADMIN', $user->getRoles(), true)) {
            $user->setRoles(['ROLE_USER']);
            $message = 'Le rôle administrateur a été retiré.';
        } else {
            $user->setRoles(['ROLE_ADMIN']);
            $message = 'L’utilisateur a été promu administrateur.';
        }

        $entityManager->flush();

        $this->addFlash('success', $message);

        return $this->redirectToRoute('app_admin_user_index');
    }

    #[Route('/{id}/toggle-visibility', name: 'app_admin_user_toggle_visibility', methods: ['POST'])]
    public function toggleVisibility(
        User $user,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        if (!$this->isCsrfTokenValid(
            'visibility-' . $user->getId(),
            $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException('Token CSRF invalide.');
        }

        $user->setIsVisible(!$user->isVisible());

        $entityManager->flush();

        $this->addFlash(
            'success',
            $user->isVisible()
                ? 'L’utilisateur est maintenant visible.'
                : 'L’utilisateur est maintenant masqué.'
        );

        return $this->redirectToRoute('app_admin_user_index');
    }

    #[Route('/new', name: 'app_admin_user_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher,
        UserRepository $userRepository
    ): Response {
        $user = new User();

        $form = $this->createForm(RegistrationFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $existingUser = $userRepository->findOneBy([
                'email' => $user->getEmail(),
            ]);

            if ($existingUser) {
                $this->addFlash(
                    'danger',
                    'Cette adresse e-mail est déjà utilisée.'
                );

                return $this->render('admin/user/new.html.twig', [
                    'userForm' => $form,
                ]);
            }

            $plainPassword = $form->get('plainPassword')->getData();

            $user->setPassword(
                $passwordHasher->hashPassword($user, $plainPassword)
            );

            $user->setRoles(['ROLE_USER']);
            $user->setIsVisible(true);

            $entityManager->persist($user);
            $entityManager->flush();

            $this->addFlash(
                'success',
                'Le nouvel utilisateur a été créé avec succès.'
            );

            return $this->redirectToRoute('app_admin_user_index');
        }

        return $this->render('admin/user/new.html.twig', [
            'userForm' => $form,
        ]);
    }

}
