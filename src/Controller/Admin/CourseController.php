<?php

namespace App\Controller\Admin;

use App\Entity\Course;
use App\Repository\CourseRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
#[Route('/admin/courses')]
final class CourseController extends AbstractController
{
    #[Route('', name: 'app_admin_course_index', methods: ['GET'])]
    public function index(CourseRepository $courseRepository): Response
    {
        return $this->render('admin/course/index.html.twig', [
            'courses' => $courseRepository->findAll(),
        ]);
    }

    #[Route('/{id}', name: 'app_admin_course_show', methods: ['GET'])]
    public function show(Course $course): Response
    {
        return $this->render('admin/course/show.html.twig', [
            'course' => $course,
        ]);
    }

    #[Route('/{id}/toggle-publication', name: 'app_admin_course_toggle', methods: ['POST'])]
    public function togglePublication(
        Course $course,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        if (!$this->isCsrfTokenValid(
            'toggle-publication-' . $course->getId(),
            $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException('Token CSRF invalide.');
        }

        $course->setIsPublished(!$course->isPublished());

        $entityManager->flush();

        $this->addFlash(
            'success',
            $course->isPublished()
                ? 'La formation est maintenant publiée.'
                : 'La formation est maintenant masquée.'
        );

        return $this->redirectToRoute('app_admin_course_index');
    }
}
