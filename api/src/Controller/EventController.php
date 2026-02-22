<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\EventRepository;
use App\Service\EventRegistrationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/events')]
final class EventController extends AbstractController
{
    public function __construct(
        private readonly EventRepository $eventRepository,
        private readonly EventRegistrationService $eventRegistrationService,
    ) {
    }

    #[Route('', name: 'event_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('event/index.html.twig', [
            'events' => $this->eventRepository->findAllOrderedByDate(),
        ]);
    }

    #[Route('/{id}', name: 'event_show', methods: ['GET'], requirements: ['id' => '\\d+'])]
    public function show(int $id): Response
    {
        $event = $this->eventRepository->find($id);

        if (null === $event) {
            throw $this->createNotFoundException('Event not found.');
        }

        return $this->render('event/show.html.twig', [
            'event' => $event,
            'errors' => [],
            'formData' => ['name' => '', 'email' => ''],
        ]);
    }

    #[Route('/{id}/register', name: 'event_register', methods: ['POST'], requirements: ['id' => '\\d+'])]
    public function register(int $id, Request $request): RedirectResponse|Response
    {
        $event = $this->eventRepository->find($id);

        if (null === $event) {
            throw $this->createNotFoundException('Event not found.');
        }

        $name = trim((string) $request->request->get('name', ''));
        $email = trim((string) $request->request->get('email', ''));

        $violations = $this->eventRegistrationService->register($event, $name, $email);

        if (0 === count($violations)) {
            $this->addFlash('success', 'Registration submitted successfully.');

            return $this->redirectToRoute('event_show', ['id' => $id]);
        }

        $errors = [];
        foreach ($violations as $violation) {
            $errors[] = $violation->getMessage();
        }

        return $this->render('event/show.html.twig', [
            'event' => $event,
            'errors' => $errors,
            'formData' => ['name' => $name, 'email' => $email],
        ]);
    }
}
