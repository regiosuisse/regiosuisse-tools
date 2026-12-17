<?php

namespace App\Controller;

use App\Entity\File;
use App\Service\EventService;
use App\Util\PvTrans;
use Mpdf\Mpdf;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Contracts\Translation\TranslatorInterface;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;
use Nelmio\ApiDocBundle\Attribute\Model;
use Nelmio\ApiDocBundle\Attribute\Security;
use OpenApi\Attributes as OA;
use Jsvrcek\ICS\CalendarExport;
use Jsvrcek\ICS\CalendarStream;
use Jsvrcek\ICS\Model\Calendar;
use Jsvrcek\ICS\Model\CalendarEvent;
use Jsvrcek\ICS\Model\Description\Location;
use Jsvrcek\ICS\Utility\Formatter;
use App\Entity\Event;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use App\Service\CommunitySubmissionService;
use App\Entity\CommunitySubmission;

#[Route(path: '/api/v1/events', name: 'api_events_')]
class ApiEventsController extends AbstractController
{
    use QueryParameterTrait;

    public function __construct(
        private EventService $eventService,
        private CommunitySubmissionService $submissionService
    ) {}
    
    #[Route(path: '', name: 'index', methods: ['GET'])]
    #[OA\Parameter(
        name: 'term',
        description: 'Search term',
        in: 'query',
        required: false,
        schema: new OA\Schema(type: 'string'),
    )]
    #[OA\Parameter(
        name: 'archive',
        description: 'Return or exclude archived events',
        in: 'query',
        required: false,
        schema: new OA\Schema(type: 'integer', enum: [0, 1]),
    )]
    #[OA\Parameter(
        name: 'type[]',
        description: 'Include only specific event types',
        in: 'query',
        required: false,
        schema: new OA\Schema(type: 'array', items: new OA\Items(type: 'string')),
    )]
    #[OA\Parameter(
        name: 'language[]',
        description: 'Include only specific languages (both name or id are valid values)',
        in: 'query',
        required: false,
        schema: new OA\Schema(type: 'array', items: new OA\Items(type: 'string')),
    )]
    #[OA\Parameter(
        name: 'location[]',
        description: 'Include only specific locations (both name or id are valid values)',
        in: 'query',
        required: false,
        schema: new OA\Schema(type: 'array', items: new OA\Items(type: 'string')),
    )]
    #[OA\Parameter(
        name: 'topic[]',
        description: 'Include only specific topics (both name or id are valid values)',
        in: 'query',
        required: false,
        schema: new OA\Schema(type: 'array', items: new OA\Items(type: 'string')),
    )]
    #[OA\Parameter(
        name: 'limit',
        description: 'Limit returned items',
        in: 'query',
        required: false,
        schema: new OA\Schema(type: 'integer'),
    )]
    #[OA\Parameter(
        name: 'offset',
        description: 'Skip returned items',
        in: 'query',
        required: false,
        schema: new OA\Schema(type: 'integer'),
    )]
    #[OA\Parameter(
        name: 'orderBy[]',
        description: 'Order items by field',
        in: 'query',
        required: false,
        schema: new OA\Schema(type: 'string', enum: ['id', 'createdAt', 'updatedAt']),
    )]
    #[OA\Parameter(
        name: 'orderDirection[]',
        description: 'Set order direction',
        in: 'query',
        required: false,
        schema: new OA\Schema(type: 'string', enum: ['ASC', 'DESC']),
    )]
    #[OA\Response(
        response: 200,
        description: 'Returns all events',
        content: new OA\JsonContent(
            type: 'array',
            items: new OA\Items(ref: new Model(type: Event::class, groups: ['id', 'event']))
        )
    )]
    #[OA\Tag(name: 'Events')]
    public function index(Request $request, EntityManagerInterface $em,
                          NormalizerInterface $normalizer): JsonResponse
    {
        $qb = $em->createQueryBuilder();

        $qb
            ->select('e')
            ->from(Event::class, 'e')
        ;

        if(!$this->isGranted('ROLE_EDITOR')) {
            $qb->andWhere('e.isPublic = TRUE');
        }

        if($this->queryParam($request, 'term')) {
            $qb
                ->andWhere('(e.title LIKE :term OR e.description LIKE :term OR e.text LIKE :term OR e.translations LIKE :term)')
                ->setParameter('term', '%'.$this->queryParam($request, 'term').'%');
        }

        if($this->queryParam($request, 'type') && !is_array($this->queryParam($request, 'type'))) {
            $qb
                ->andWhere('e.type = :type')
                ->setParameter('type', $this->queryParam($request, 'type'))
            ;
        }

        if($this->queryParam($request, 'type') && is_array($this->queryParam($request, 'type'))) {
            $qb
                ->andWhere('e.type IN (:types)')
                ->setParameter('types', $this->queryParam($request, 'type'))
            ;
        }

        if($this->queryParam($request, 'archive')) {
            $qb
                ->andWhere('e.endDate < :endDate')
                ->setParameter('endDate', new \DateTime(), Types::DATETIME_MUTABLE)
                ->addOrderBy('e.startDate', \SortDirection::Descending)
            ;
        }

        if($this->queryParam($request, 'archive') === '0') {
            $qb
                ->andWhere('e.endDate >= :endDate')
                ->setParameter('endDate', new \DateTime(), Types::DATETIME_MUTABLE)
                ->addOrderBy('e.startDate', \SortDirection::Ascending)
            ;
        }

        if($this->queryParam($request, 'language') && is_array($this->queryParam($request, 'language')) && count($this->queryParam($request, 'language'))) {
            foreach($this->queryParam($request, 'language') as $key => $language) {
                $qb
                    ->leftJoin('e.languages', 'language'.$key)
                    ->andWhere('language'.$key.'.name = :language'.$key.' OR language'.$key.'.id = :languageId'.$key)
                    ->setParameter('language'.$key, $language)
                    ->setParameter('languageId'.$key, $language)
                ;
            }
        }

        if($this->queryParam($request, 'location') && is_array($this->queryParam($request, 'location')) && count($this->queryParam($request, 'location'))) {
            foreach($this->queryParam($request, 'location') as $key => $location) {
                $qb
                    ->leftJoin('e.locations', 'location'.$key)
                    ->andWhere('location'.$key.'.name = :location'.$key.' OR location'.$key.'.id = :locationId'.$key)
                    ->setParameter('location'.$key, $location)
                    ->setParameter('locationId'.$key, $location)
                ;
            }
        }

        if($this->queryParam($request, 'topic') && is_array($this->queryParam($request, 'topic')) && count($this->queryParam($request, 'topic'))) {

            foreach($this->queryParam($request, 'topic') as $key => $topic) {

                $qb
                    ->leftJoin('e.topics', 'topic'.$key)
                    ->andWhere('topic'.$key.'.name = :topic'.$key.' OR topic'.$key.'.id = :topicId'.$key)
                    ->setParameter('topic'.$key, $topic)
                    ->setParameter('topicId'.$key, $topic)
                ;

            }

        }

        if($this->queryParam($request, 'limit')) {
            $qb->setMaxResults($this->queryParam($request, 'limit'));
        }

        if($this->queryParam($request, 'offset')) {
            $qb->setFirstResult($this->queryParam($request, 'offset'));
        }

        if($this->queryParam($request, 'orderBy') && is_array($this->queryParam($request, 'orderBy')) && count($this->queryParam($request, 'orderBy'))) {

            foreach($this->queryParam($request, 'orderBy') as $key => $orderBy) {

                if(!in_array($orderBy, ['id', 'createdAt', 'updatedAt', 'startDate', 'endDate'])) {
                    continue;
                }

                $direction = 'ASC';

                if($this->queryParam($request, 'orderDirection') && is_array($this->queryParam($request, 'orderDirection')) &&
                    count($this->queryParam($request, 'orderDirection')) && array_key_exists($key, $this->queryParam($request, 'orderDirection')) &&
                    in_array($this->queryParam($request, 'orderDirection')[$key], ['ASC', 'DESC'])) {
                    $direction = $this->queryParam($request, 'orderDirection')[$key];
                }

                $qb
                    ->addOrderBy('e.'.$orderBy, $direction)
                ;

            }

        } else {
            $qb
                ->addOrderBy('e.startDate', \SortDirection::Descending)
            ;
        }

        $events = $qb->getQuery()->getResult();

        $result = $normalizer->normalize($events, null, [
            'groups' => ['id', 'event', 'topic', 'language', 'location'],
        ]);

        return $this->json($result);
    }
    
    #[Route(path: '/{id}', name: 'get', methods: ['GET'])]
    #[OA\Response(
        response: 200,
        description: 'Returns a single event',
        content: new OA\JsonContent(
            ref: new Model(type: Event::class, groups: ['id', 'event'])
        )
    )]
    #[OA\Tag(name: 'Events')]
    public function find(Request $request, EntityManagerInterface $em,
                         NormalizerInterface $normalizer): JsonResponse
    {
        $event = $em->getRepository(Event::class)
            ->find($request->attributes->get('id'));

        $result = $normalizer->normalize($event, null, [
            'groups' => ['id', 'event', 'topic', 'language', 'location'],
        ]);

        return $this->json($result);
    }
    
    #[Route(path: '', name: 'create', methods: ['POST'])]
    #[IsGranted('ROLE_EDITOR')]
    #[OA\Response(
        response: 200,
        description: 'Create an event',
        content: new OA\JsonContent(
            ref: new Model(type: Event::class, groups: ['id', 'event'])
        )
    )]
    #[OA\Tag(name: 'Events')]
    #[Security(name: 'cookieAuth')]
    public function create(Request $request, EntityManagerInterface $em,
                           NormalizerInterface $normalizer, EventService $eventService): JsonResponse
    {
        $payload = json_decode($request->getContent(), true);

        if(($errors = $eventService->validateEventPayload($payload)) !== true) {
            return $this->json($errors, 400);
        }

        $event = $eventService->createEvent($payload);

        $result = $normalizer->normalize($event, null, [
            'groups' => ['id', 'event'],
        ]);

        return $this->json($result);
    }
    
    #[Route(path: '/{id}', name: 'update', methods: ['PUT'])]
    #[IsGranted('ROLE_EDITOR')]
    #[OA\Response(
        response: 200,
        description: 'Update an event',
        content: new OA\JsonContent(
            ref: new Model(type: Event::class, groups: ['id', 'event'])
        )
    )]
    #[OA\Tag(name: 'Events')]
    #[Security(name: 'cookieAuth')]
    public function update(Request $request, EntityManagerInterface $em,
                           NormalizerInterface $normalizer, EventService $eventService): JsonResponse
    {
        $event = $em->getRepository(Event::class)
            ->find($request->attributes->get('id'));

        $payload = json_decode($request->getContent(), true);

        if(($errors = $eventService->validateEventPayload($payload)) !== true) {
            return $this->json($errors, 400);
        }

        $event = $eventService->updateEvent($event, $payload);

        $result = $normalizer->normalize($event, null, [
            'groups' => ['id', 'event'],
        ]);

        return $this->json($result);
    }
    
    #[Route(path: '/{id}', name: 'delete', methods: ['DELETE'])]
    #[IsGranted('ROLE_EDITOR')]
    #[OA\Response(
        response: 200,
        description: 'Delete an event',
        content: new OA\JsonContent(
            type: 'array',
            items: new OA\Items(type: 'string'),
            default: []
        )
    )]
    #[OA\Tag(name: 'Events')]
    #[Security(name: 'cookieAuth')]
    public function delete(Request $request, EntityManagerInterface $em,
                           NormalizerInterface $normalizer, EventService $eventService): JsonResponse
    {
        $event = $em->getRepository(Event::class)
            ->find($request->attributes->get('id'));

        $eventService->deleteEvent($event);

        return $this->json([]);
    }
    
    #[Route(path: '/public/{id}', name: 'public', methods: ['GET'])]
    #[OA\Response(
        response: 200,
        description: 'Returns a single event',
        content: new OA\JsonContent(
            ref: new Model(type: Event::class, groups: ['id', 'event'])
        )
    )]
    #[OA\Tag(name: 'Events')]
    public function publicAction(Request $request, EntityManagerInterface $em,
                                 NormalizerInterface $normalizer): JsonResponse
    {
        $event = $em
            ->getRepository(Event::class)
            ->find($request->attributes->get('id'));

        if(!$event) {
            throw $this->createNotFoundException();
        }

        $result = $normalizer->normalize($event, null, [
            'groups' => ['id', 'event'],
        ]);

        return $this->json($result);
    }
    
    #[Route(path: '/export/{id}-{_locale}.pdf', name: 'export_pdf', methods: ['GET'])]
    #[OA\Response(
        response: 200,
        description: 'Returns a file',
        content: new OA\MediaType(mediaType: 'application/pdf', schema: new OA\Schema(type: 'string', format: 'binary'))
    )]
    #[OA\Tag(name: 'Events')]
    public function exportPdf(Request $request, EntityManagerInterface $em,
                               TranslatorInterface $translator): Response
    {
        $event = $em->getRepository(Event::class)
            ->find($request->attributes->get('id'));

        if(!$event) {
            throw $this->createNotFoundException();
        }

        if(!$event->getIsPublic() && !$this->isGranted('ROLE_EDITOR')) {
            throw $this->createNotFoundException();
        }

        $mpdf = new Mpdf([
            'fontDir' => [
                __DIR__.'/../../assets/fonts/',
            ],
            'fontdata' => [
                'helveticaneue' => [
                    'R' => 'helveticaneue.ttf',
                    'B' => 'helveticaneuebold.ttf',
                ]
            ],
            'margin_left' => 20,
            'margin_right' => 15,
            'margin_top' => 20,
            'margin_bottom' => 25,
            'margin_header' => 10,
            'margin_footer' => 10,
            'default_font' => 'helveticaneue',
        ]);

        $mpdf->SetTitle(PvTrans::translate($event, 'title', $request->getLocale()));
        $mpdf->SetDisplayMode('fullpage');
        $mpdf->shrink_tables_to_fit = 1;

        $image = PvTrans::translate($event, 'images', $request->getLocale())[0] ?? null;

        $imageDescription = ($image['description'.strtoupper($request->getLocale())] ?? '') ?: ($image['description'] ?? '');
        $copyright = $image['copyright'] ?? null;

        $file = isset($image['id'])
            ? $em->getRepository(File::class)->find($image['id'])
            : null;
        $image = null;

        if($file) {
            $imagick = new \Imagick();
            $data = stream_get_contents($file->getData());
            $data = count(explode(';base64,', $data)) >= 2 ? explode(';base64,', $data, 2)[1] : $data;
            $imagick->readImageBlob(base64_decode($data));

            $image = tempnam(sys_get_temp_dir(), 'event'.$file->getId());
            file_put_contents($image, $imagick->getImageBlob());
        }

        try {
            $mpdf->WriteHTML($this->renderView('pdf/event.html.twig', [
                'event' => $event,
                'image' => $image,
                'imageDescription' => $imageDescription,
                'copyright' => $copyright,
            ]));
        } finally {
            if($image) {
                unlink($image);
            }
        }

        $extension = 'pdf';
        $fileName = $translator->trans('Agenda')
            .' - '.PvTrans::translate($event, 'title', $request->getLocale())
            .'.'.$extension;
        $fileName = str_replace(['/', '\\'], '-', $fileName);

        $tmpFile = tempnam(sys_get_temp_dir(), 'event'.$event->getId());

        $mpdf->Output($tmpFile, \Mpdf\Output\Destination::FILE);

        $response = $this->file($tmpFile, $fileName, ResponseHeaderBag::DISPOSITION_INLINE);
        $response->headers->set('Content-Type', 'application/pdf');

        $response->deleteFileAfterSend(true);

        return $response;

    }

    #[Route(path: '/{_locale}/{id}.ics', name: 'ics', methods: ['GET'])]
    #[OA\Response(
        response: 200,
        description: 'Returns a calendar file for the event',
        content: new OA\MediaType(mediaType: 'text/calendar', schema: new OA\Schema(type: 'string', format: 'binary'))
    )]
    #[OA\Tag(name: 'Events')]
    public function ics(Request $request, EntityManagerInterface $em): Response
    {
        /** @var Event $event */
        $event = $em
            ->getRepository(Event::class)
            ->find($request->attributes->get('id'));

        if(!$event || (!$event->getIsPublic() && !$this->isGranted('ROLE_ADMIN'))) {
            throw $this->createNotFoundException();
        }

        $title = $event->getTitle();

        if($request->getLocale() !== 'de' && isset($event->getTranslations()[$request->getLocale()]['title']) && $event->getTranslations()[$request->getLocale()]['title']) {
            $title = $event->getTranslations()[$request->getLocale()]['title'];
        }

        $description = $event->getText();

        if($request->getLocale() !== 'de' && isset($event->getTranslations()[$request->getLocale()]['text']) && $event->getTranslations()[$request->getLocale()]['text']) {
            $description = $event->getTranslations()[$request->getLocale()]['text'];
        }

        $description = str_replace('</p>', PHP_EOL.PHP_EOL, $description);
        $description = str_replace('</h1>', PHP_EOL.PHP_EOL, $description);
        $description = str_replace('</h2>', PHP_EOL.PHP_EOL, $description);
        $description = str_replace('</h3>', PHP_EOL.PHP_EOL, $description);
        $description = str_replace('</h4>', PHP_EOL.PHP_EOL, $description);
        $description = str_replace('</h5>', PHP_EOL.PHP_EOL, $description);
        $description = str_replace('</h6>', PHP_EOL.PHP_EOL, $description);
        $description = str_replace('<ul>', PHP_EOL, $description);
        $description = str_replace('<ol>', PHP_EOL, $description);
        $description = str_replace('</ul>', PHP_EOL, $description);
        $description = str_replace('</ol>', PHP_EOL, $description);
        $description = str_replace('</li>', PHP_EOL, $description);
        $description = str_replace('</div>', PHP_EOL, $description);
        $description = strip_tags(html_entity_decode($description));

        $icsEvent = new CalendarEvent();

        $icsEvent
            ->setStart($event->getStartDate())
            ->setEnd($event->getEndDate())
            ->setSummary($title)
            ->setDescription($description)
            ->setUid('event-'.$request->getLocale().'-'.$event->getId())
        ;

        if($event->getLocation()) {
            $icsLocation = new Location();
            $icsLocation
                ->setName($event->getLocation())
            ;
            $icsEvent->addLocation($icsLocation);
        }

        $calendar = new Calendar();
        $calendar
            ->setProdId('-//Planval//EventCalendar//'.strtoupper($request->getLocale()))
            ->addEvent($icsEvent)
        ;

        $calendarExport = new CalendarExport(new CalendarStream, new Formatter());
        $calendarExport->addCalendar($calendar);

        $response = new Response();
        $response->setContent($calendarExport->getStream());
        $response->headers->set('Content-Type', 'text/calendar');

        return $response;

    }

    #[Route('/embed/{_locale}', name: 'api_events_create_from_embed', methods: ['POST'])]
    public function createFromEmbed(Request $request): Response
    {
        try {
            $data = json_decode($request->getContent(), true);
            
            // Create pending submission and send verification email
            $submission = $this->submissionService->createPendingSubmission(
                $data, 
                CommunitySubmission::TYPE_EVENT
            );
            
            // Return URL for confirmation page
            return $this->json([
                'redirectUrl' => $this->generateUrl('community_submission_confirmation', [], UrlGeneratorInterface::ABSOLUTE_URL)
            ]);

        } catch (\Exception $e) {
            return $this->json([
                'error' => $e->getMessage()
            ], Response::HTTP_BAD_REQUEST);
        }
    }
}