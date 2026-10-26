<?php

namespace App\Controller;

use App\Entity\Course;
use App\Form\CourseType;
use App\Entity\Comment;
use App\Entity\User;
use App\Form\CommentType;
use App\Repository\CommentRepository;
use Symfony\Component\HttpFoundation\Request;
use App\Repository\CourseRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\Slugger\SluggerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

class CourseController extends AbstractController
{
    #[Route('/courses', name: 'app_course_index', methods: ['GET'])]
    public function index(
        CourseRepository $courseRepository
    ): Response {
        return $this->render('courses/index.html.twig', [
            'pageTitle' => 'Nos formations',
            'courses' => $courseRepository->findBy(['isPublished' => true]),
        ]);
    }

    #[Route('/courses/new', name: 'app_course_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        SluggerInterface $slugger
    ): Response {
        $course = new Course();

        $form = $this->createForm(CourseType::class, $course);
        $form->handleRequest($request);

        if ($response = $this->checkAdmin()) {
            return $response;
        }

        if ($form->isSubmitted() && $form->isValid()) {
            $course->setSlug(
                strtolower($slugger->slug($course->getTitle())->toString())
            );

            $entityManager->persist($course);
            $entityManager->flush();

            $this->checkAdmin();
            $this->addFlash('success', 'Formation ajoutée avec succès.');

            return $this->redirectToRoute('app_admin_course_index');
        }

        return $this->render('courses/new.html.twig', [
            'form' => $form,
            'isAdminPage' => true,
        ]);
    }

    #[Route('/courses/{id}/edit', name: 'app_course_edit', methods: ['GET', 'POST'])]
    public function edit(
        int $id,
        Request $request,
        CourseRepository $courseRepository,
        EntityManagerInterface $entityManager,
        SluggerInterface $slugger
    ): Response {
        $course = $courseRepository->find($id);

        if ($response = $this->checkAdmin()) {
            return $response;
        }

        if (!$course) {
            throw $this->createNotFoundException('Formation introuvable.');
        }

        $form = $this->createForm(CourseType::class, $course);
        $form->handleRequest($request);



        if ($form->isSubmitted() && $form->isValid()) {
            $course->setSlug(
                strtolower($slugger->slug($course->getTitle())->toString())
            );

            $entityManager->flush();
            $this->checkAdmin();
            $this->addFlash('success', 'Formation modifiée avec succès.');

            return $this->redirectToRoute('app_admin_course_index');
        }

        return $this->render('courses/new.html.twig', [
            'form' => $form,
            'pageTitle' => 'Modifier une formation',
            'isAdminPage' => true,
        ]);
    }

    #[Route('/courses/{id}/delete', name: 'app_course_delete', methods: ['POST'])]
    public function delete(
        int $id,
        Request $request,
        CourseRepository $courseRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $course = $courseRepository->find($id);

        if ($response = $this->checkAdmin()) {
            return $response;
        }
        if (!$course) {
            throw $this->createNotFoundException('Formation introuvable.');
        }

        if ($this->isCsrfTokenValid(
            'delete' . $course->getId(),
            $request->request->get('_token')
        )) {
            $entityManager->remove($course);
            $entityManager->flush();

            $this->checkAdmin();
            $this->addFlash('success', 'Formation supprimée avec succès.');
        }

        return $this->redirectToRoute('app_admin_course_index');
    }


    #[Route('/courses/{id}', name: 'app_course_show', methods: ['GET', 'POST'])]
    public function show(
        int $id,
        Request $request,
        CourseRepository $courseRepository,
        CommentRepository $commentRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $course = $courseRepository->find($id);

        if (!$course) {
            throw $this->createNotFoundException('Formation introuvable.');
        }

        if (!$course->isPublished()) {
            $this->addFlash(
                'warning',
                'Cette formation n’est pas disponible pour le moment.'
            );

            return $this->redirectToRoute('app_course_index');
        }

        $comment = new Comment();
        $comment->setCourse($course);

        $form = $this->createForm(CommentType::class, $comment);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if (!$this->isGranted('ROLE_USER')) {
                $this->addFlash(
                    'error',
                    'Vous devez vous connecter pour publier un commentaire.'
                );

                return $this->redirectToRoute('app_login');
            }

            $user = $this->getUser();

            if (!$user instanceof User) {
                throw $this->createAccessDeniedException();
            }

            $existingComment = $commentRepository
                ->findUserCommentForCourse($user, $course);

            if ($existingComment !== null) {
                $this->addFlash(
                    'error',
                    'Vous avez déjà publié un commentaire pour cette formation.'
                );

                return $this->redirectToRoute('app_course_show', [
                    'id' => $course->getId(),
                ]);
            }

            $comment->setUser($user);
            $comment->setCreatedAt(new \DateTimeImmutable());

            $entityManager->persist($comment);
            $entityManager->flush();

            $this->addFlash('success', 'Votre commentaire a été publié.');

            return $this->redirectToRoute('app_course_show', [
                'id' => $course->getId(),
            ]);
        }


        $comments = $commentRepository->findBy(
            [
                'course' => $course,
                'isActive' => true,
            ],
            ['createdAt' => 'DESC']
        );

        $inactiveComment = null;
        $currentUser = $this->getUser();

        if ($currentUser instanceof User) {
            $inactiveComment = $commentRepository->findOneBy(
                [
                    'course' => $course,
                    'user' => $currentUser,
                    'isActive' => false,
                ],
                ['createdAt' => 'DESC']
            );
        }

        $averageRating = 0;

        if (count($comments) > 0) {
            $totalRating = 0;

            foreach ($comments as $activeComment) {
                $totalRating += $activeComment->getRating() ?? 0;
            }

            $averageRating = $totalRating / count($comments);
        }

        return $this->render('courses/show.html.twig', [
            'course' => $course,
            'comments' => $comments,
            'commentForm' => $form,
            'averageRating' => $averageRating,
            'inactiveComment' => $inactiveComment,
        ]);

        $averageRating = 0;

        if (count($comments) > 0) {
            $totalRating = 0;

            foreach ($comments as $comment) {
                $totalRating += $comment->getRating() ?? 0;
            }

            $averageRating = $totalRating / count($comments);
        }

        return $this->render('courses/show.html.twig', [
            'course' => $course,
            'comments' => $comments,
            'commentForm' => $form,
            'averageRating' => $averageRating,
        ]);
    }

    private function checkAdmin(): ?Response
    {
        if (!$this->isGranted('ROLE_ADMIN')) {
            return $this->redirectToRoute('app_course_index');
        }

        return null;
    }
    #[Route('/access-denied', name: 'app_access_denied')]
    public function accessDenied(): Response
    {
        return $this->redirectToRoute('app_course_index');
    }
}
