<?php

declare(strict_types=1);

namespace App\Controller;

use App\Form\RegistrationType;
use App\Repository\EventRepository;
use App\Service\EventRegistrationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/events')]
final class EventController extends AbstractController
{
    private const EVENTS_PER_PAGE = 20;

    public function __construct(
        private readonly EventRepository $eventRepository,
        private readonly EventRegistrationService $eventRegistrationService,
    ) {
    }

    #[Route('', name: 'event_index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $page = max(1, $request->query->getInt('page', 1));
        $events = $this->eventRepository->findOrderedByDatePage($page, self::EVENTS_PER_PAGE);
        $hasNextPage = count($events) > self::EVENTS_PER_PAGE;

        if ($hasNextPage) {
            array_pop($events);
        }

        return $this->render('event/index.html.twig', [
            'events' => $events,
            'currentPage' => $page,
            'hasPreviousPage' => $page > 1,
            'hasNextPage' => $hasNextPage,
        ]);
    }

    #[Route('/{id}', name: 'event_show', requirements: ['id' => '\\d+'], methods: ['GET'])]
    public function show(int $id): Response
    {
        $event = $this->eventRepository->find($id);

        if (null === $event) {
            throw $this->createNotFoundException('Event not found.');
        }

        $form = $this->createForm(RegistrationType::class, [
            'name' => '',
            'email' => '',
        ], [
            'action' => $this->generateUrl('event_register', ['id' => $id]),
            'method' => 'POST',
        ]);

        return $this->render('event/show.html.twig', [
            'event' => $event,
            'registrationForm' => $form->createView(),
        ]);
    }

    #[Route('/{id}/register', name: 'event_register', requirements: ['id' => '\\d+'], methods: ['POST'])]
    public function register(int $id, Request $request): RedirectResponse|Response
    {
        $event = $this->eventRepository->find($id);

        if (null === $event) {
            throw $this->createNotFoundException('Event not found.');
        }

        $form = $this->createForm(RegistrationType::class, [
            'name' => '',
            'email' => '',
        ], [
            'action' => $this->generateUrl('event_register', ['id' => $id]),
            'method' => 'POST',
        ]);

        $form->handleRequest($request);

        if (!$form->isSubmitted() || !$form->isValid()) {
            $this->addFlash('failure', 'Please fix the form errors and try again.');

            return $this->render('event/show.html.twig', [
                'event' => $event,
                'registrationForm' => $form->createView(),
            ]);
        }

        /** @var array{name: string, email: string} $data */
        $data = $form->getData();

        $violations = $this->eventRegistrationService->register($event, trim($data['name']), trim($data['email']));

        if (0 === count($violations)) {
            $this->addFlash('success', 'Registration submitted successfully.');

            return $this->redirectToRoute('event_show', ['id' => $id]);
        }

        $this->addFlash('failure', 'Registration could not be submitted.');

        foreach ($violations as $violation) {
            $form->addError(new FormError($violation->getMessage()));
        }

        return $this->render('event/show.html.twig', [
            'event' => $event,
            'registrationForm' => $form->createView(),
        ]);
    }
}
