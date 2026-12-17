<?php

namespace App\Controller;

use App\Entity\ContactGroup;
use App\Service\ContactGroupService;
use Doctrine\ORM\EntityManagerInterface;
use Nelmio\ApiDocBundle\Attribute\Model;
use Nelmio\ApiDocBundle\Attribute\Security;
use OpenApi\Attributes as OA;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\HttpFoundation\Response;
use App\Service\ContactService;
use App\Entity\Contact;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use App\Entity\CommunitySubmission;
use App\Service\CommunitySubmissionService;

#[Route(path: '/api/v1/contact-groups', name: 'api_contact_groups')]
class ApiContactGroupsController extends AbstractController
{
    use QueryParameterTrait;

    public function __construct(
        private CommunitySubmissionService $submissionService
    ) {}

    #[Route(path: '', name: 'index', methods: ['GET'])]
    #[OA\Parameter(
        name: 'ids[]',
        description: 'Set specific ids to select',
        in: 'query',
        required: false,
        schema: new OA\Schema(type: 'array', items: new OA\Items(type: 'integer')),
    )]
    #[OA\Parameter(
        name: 'term',
        description: 'Search term',
        in: 'query',
        required: false,
        schema: new OA\Schema(type: 'string'),
    )]
    #[OA\Parameter(
        name: 'status[]',
        description: 'Return contact groups by status',
        in: 'query',
        required: false,
        schema: new OA\Schema(type: 'string', enum: ['public', 'draft']),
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
        description: 'Returns all contact groups',
        content: new OA\JsonContent(
            type: 'array',
            items: new OA\Items(ref: new Model(type: ContactGroup::class, groups: ['id', 'contact_group']))
        )
    )]
    #[OA\Tag(name: 'ContactGroups')]
    public function index(Request $request, EntityManagerInterface $em,
                          NormalizerInterface $normalizer): JsonResponse
    {
        $qb = $em->createQueryBuilder();

        $qb
            ->select('c')
            ->from(ContactGroup::class, 'c')
        ;

        if($this->queryParam($request, 'ids') && !is_array($this->queryParam($request, 'ids'))) {
            $qb
                ->andWhere('c.id IN (:ids)')
                ->setParameter('ids', array_map('trim', explode(',', $this->queryParam($request, 'ids'))))
            ;
        }

        if($this->queryParam($request, 'ids') && is_array($this->queryParam($request, 'ids'))) {
            $qb
                ->andWhere('c.id IN (:ids)')
                ->setParameter('ids', $this->queryParam($request, 'ids'))
            ;
        }

        if($this->queryParam($request, 'term')) {
            $qb
                ->andWhere('(c.id LIKE :term OR c.name LIKE :term OR c.translations LIKE :term)')
                ->setParameter('term', '%'.$this->queryParam($request, 'term').'%');
        }

        if($this->queryParam($request, 'status') && is_array($this->queryParam($request, 'status')) && count($this->queryParam($request, 'status'))) {

            $statusQuery = [];

            foreach($this->queryParam($request, 'status') as $key => $status) {

                $statusQuery[] = 'c.isPublic = :isPublic'.$key;

                $qb
                    ->setParameter('isPublic'.$key, $status === 'public')
                ;
            }

            $qb
                ->andWhere(implode(' OR ', $statusQuery))
            ;

        }

        if($this->queryParam($request, 'limit')) {
            $qb->setMaxResults($this->queryParam($request, 'limit'));
        }

        if($this->queryParam($request, 'offset')) {
            $qb->setFirstResult($this->queryParam($request, 'offset'));
        }

        if($this->queryParam($request, 'orderBy') && is_array($this->queryParam($request, 'orderBy')) && count($this->queryParam($request, 'orderBy'))) {

            foreach($this->queryParam($request, 'orderBy') as $key => $orderBy) {

                if(!in_array($orderBy, ['id', 'createdAt', 'updatedAt', 'name', 'position'])) {
                    continue;
                }

                $direction = 'ASC';

                if($this->queryParam($request, 'orderDirection') && is_array($this->queryParam($request, 'orderDirection')) &&
                    count($this->queryParam($request, 'orderDirection')) && array_key_exists($key, $this->queryParam($request, 'orderDirection')) &&
                    in_array($this->queryParam($request, 'orderDirection')[$key], ['ASC', 'DESC'])) {
                    $direction = $this->queryParam($request, 'orderDirection')[$key];
                }

                $qb
                    ->addOrderBy('c.'.$orderBy, $direction)
                ;

            }

        } else {
            $qb
                ->addOrderBy('c.position', \SortDirection::Ascending)
            ;
        }

        $contactGroups = $qb->getQuery()->getResult();

        $result = $normalizer->normalize($contactGroups, null, [
            'groups' => ['id', 'contact_group'],
        ]);

        return $this->json($result);
    }

    #[Route(path: '/{id}', name: 'get', methods: ['GET'])]
    #[OA\Response(
        response: 200,
        description: 'Returns a single contact group',
        content: new OA\JsonContent(
            ref: new Model(type: ContactGroup::class, groups: ['id', 'contact_group'])
        )
    )]
    #[OA\Tag(name: 'ContactGroups')]
    public function find(Request $request, EntityManagerInterface $em, NormalizerInterface $normalizer): JsonResponse
    {
        $contactGroup = $em->getRepository(ContactGroup::class)
            ->find($request->attributes->get('id'));

        $result = $normalizer->normalize($contactGroup, null, [
            'groups' => ['id', 'contact_group'],
        ]);

        return $this->json($result);
    }

    #[Route(path: '', name: 'create', methods: ['POST'])]
    #[IsGranted('ROLE_EDITOR')]
    #[OA\Response(
        response: 200,
        description: 'Create a contact group',
        content: new OA\JsonContent(
        ref: new Model(type: ContactGroup::class, groups: ['id', 'contact_group'])
        )
    )]
    #[OA\Tag(name: 'ContactGroups')]
    #[Security(name: 'cookieAuth')]
    public function create(Request $request, EntityManagerInterface $em,
                           NormalizerInterface $normalizer, ContactGroupService $contactGroupService): JsonResponse
    {
        $payload = json_decode($request->getContent(), true);

        $errors = $contactGroupService->validateContactGroupPayload($payload);

        if(is_countable($errors) ? count($errors) : 0) {
            return $this->json([
                'errors' => $errors
            ], 400);
        }

        $contactGroup = $contactGroupService->createContactGroup($payload);

        $result = $normalizer->normalize($contactGroup, null, [
            'groups' => ['id', 'contact_group'],
        ]);

        return $this->json($result);
    }

    #[Route(path: '/{id}', name: 'update', methods: ['PUT'])]
    #[IsGranted('ROLE_EDITOR')]
    #[OA\Response(
        response: 200,
        description: 'Update a contact group',
        content: new OA\JsonContent(
            ref: new Model(type: ContactGroup::class, groups: ['id', 'contact_group'])
        )
    )]
    #[OA\Tag(name: 'ContactGroups')]
    #[Security(name: 'cookieAuth')]
    public function update(Request $request, EntityManagerInterface $em,
                           NormalizerInterface $normalizer, ContactGroupService $contactGroupService): JsonResponse
    {
        $contactGroup = $em->getRepository(ContactGroup::class)
            ->find($request->attributes->get('id'));

        $payload = json_decode($request->getContent(), true);

        // Ensure publicOptIn is included in the payload
        $payload['publicOptIn'] = $payload['publicOptIn'] ?? false;

        $errors = $contactGroupService->validateContactGroupPayload($payload);

        if(is_countable($errors) ? count($errors) : 0) {
            return $this->json([
                'errors' => $errors
            ], 400);
        }

        $contactGroup = $contactGroupService->updateContactGroup($contactGroup, $payload);

        $result = $normalizer->normalize($contactGroup, null, [
            'groups' => ['id', 'contact_group'],
        ]);

        return $this->json($result);
    }

    #[Route(path: '/{id}', name: 'delete', methods: ['DELETE'])]
    #[IsGranted('ROLE_EDITOR')]
    #[OA\Response(
        response: 200,
        description: 'Delete a contact group',
        content: new OA\JsonContent(
            type: 'array',
            items: new OA\Items(type: 'string'),
            default: []
        )
    )]
    #[OA\Tag(name: 'ContactGroups')]
    #[Security(name: 'cookieAuth')]
    public function delete(Request $request, EntityManagerInterface $em,
                           NormalizerInterface $normalizer, ContactGroupService $contactGroupService): JsonResponse
    {
        $contactGroup = $em->getRepository(ContactGroup::class)
            ->find($request->attributes->get('id'));

        $contactGroupService->deleteContactGroup($contactGroup);

        return $this->json([]);
    }

    #[Route(path: '/opt-in', name: 'opt_in', methods: ['POST'])]
    #[OA\Tag(name: 'ContactGroups')]
    public function optIn(Request $request, EntityManagerInterface $em): JsonResponse
    {
        $payload = json_decode($request->getContent(), true);
        $contactData = $payload['contact'] ?? [];
        $contactGroupIds = $payload['contactGroups'] ?? [];

        // Check if all requested groups allow public opt-in
        $contactGroups = $em->getRepository(ContactGroup::class)->findBy(['id' => $contactGroupIds]);
        foreach ($contactGroups as $contactGroup) {
            if (!$contactGroup->getPublicOptIn()) {
                return new JsonResponse(['message' => 'One or more of the requested contact groups do not allow public opt-in'], Response::HTTP_BAD_REQUEST);
            }
        }

        try {
            // Create pending submission and send verification email
            $submissionData = [
                'contactInfo' => [
                    'email' => $contactData['email'],
                    'firstName' => $contactData['firstname'] ?? '',
                    'lastName' => $contactData['lastname'] ?? '',
                    'languageCode' => $contactData['locale'] ?? 'de',
                    'type' => 'person',
                    'isPublic' => false,
                    'gender' => $contactData['gender'] ?? null
                ],
                'contactGroups' => $contactGroupIds
            ];

            $this->submissionService->createPendingSubmission(
                $submissionData, 
                CommunitySubmission::TYPE_NEWSLETTER
            );

            return new JsonResponse(['message' => 'Opt-in email sent'], Response::HTTP_OK);
        } catch (\Exception $e) {
            return new JsonResponse(['error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route(path: '/confirm-opt-in', name: 'confirm_opt_in', methods: ['GET'], priority: 2)]
    #[OA\Tag(name: 'ContactGroups')]
    public function confirmOptIn(Request $request): Response
    {
        $code = $this->queryParam($request, 'code');
        
        $success = $this->submissionService->verifySubmission($code);

        return $this->render('contact/confirmation.html.twig', [
            'success' => $success,
        ]);
    }

}