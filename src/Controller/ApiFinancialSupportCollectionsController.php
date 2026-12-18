<?php

namespace App\Controller;

use App\Entity\FinancialSupport;
use App\Entity\FinancialSupportCollection;
use App\Service\FinancialSupportCollectionService;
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

#[Route(path: '/api/v1/financial-support-collections', name: 'api_financial_support_collections_')]
class ApiFinancialSupportCollectionsController extends AbstractController
{

    #[Route(path: '', name: 'index', methods: ['GET'])]
    #[OA\Response(
        response: 200,
        description: 'Returns all financial support collections',
        content: new OA\JsonContent(
            type: 'array',
            items: new OA\Items(ref: new Model(type: FinancialSupportCollection::class, groups: ['id', 'financial_support_collection']))
        )
    )]
    #[OA\Tag(name: 'Financial Support Collections')]
    public function index(EntityManagerInterface $em, NormalizerInterface $normalizer): JsonResponse
    {
        $financialSupportCollections = $em->getRepository(FinancialSupportCollection::class)->findAll();

        $result = $normalizer->normalize($financialSupportCollections, null, [
            'groups' => ['id', 'financial_support_collection'],
        ]);

        return $this->json($result);
    }

    #[Route(path: '/{id}', name: 'get', methods: ['GET'])]
    #[OA\Response(
        response: 200,
        description: 'Returns a single financial support collection',
        content: new OA\JsonContent(
            ref: new Model(type: FinancialSupportCollection::class, groups: ['id', 'financial_support_collection'])
        )
    )]
    #[OA\Tag(name: 'Financial Support Collections')]
    public function find(Request $request, EntityManagerInterface $em, NormalizerInterface $normalizer): JsonResponse
    {
        $financialSupportCollection = $em->getRepository(FinancialSupportCollection::class)
            ->find($request->attributes->get('id'));

        $result = $normalizer->normalize($financialSupportCollection, null, [
            'groups' => ['id', 'financial_support_collection'],
        ]);

        return $this->json($result);
    }

    #[Route(path: '', name: 'create', methods: ['POST'])]
    #[IsGranted('ROLE_EDITOR')]
    #[OA\Response(
        response: 200,
        description: 'Create a financial support collection',
        content: new OA\JsonContent(
            ref: new Model(type: FinancialSupportCollection::class, groups: ['id', 'financial_support_collection'])
        )
    )]
    #[OA\Tag(name: 'Financial Support Collections')]
    #[Security(name: 'cookieAuth')]
    public function create(Request $request, EntityManagerInterface $em, NormalizerInterface $normalizer,
                           FinancialSupportCollectionService $financialSupportCollectionService): JsonResponse
    {
        $payload = json_decode($request->getContent(), true);

        if(($errors = $financialSupportCollectionService->validateFinancialSupportCollectionPayload($payload)) !== true) {
            return $this->json($errors, 400);
        }

        $financialSupportCollection = $financialSupportCollectionService->createFinancialSupportCollection($payload);

        $result = $normalizer->normalize($financialSupportCollection, null, [
            'groups' => ['id', 'financial_support_collection'],
        ]);

        return $this->json($result);
    }

    #[Route(path: '/{id}', name: 'update', methods: ['PUT'])]
    #[IsGranted('ROLE_EDITOR')]
    #[OA\Response(
        response: 200,
        description: 'Update a financial support collection',
        content: new OA\JsonContent(
            ref: new Model(type: FinancialSupportCollection::class, groups: ['id', 'financial_support_collection'])
        )
    )]
    #[OA\Tag(name: 'Financial Support Collections')]
    #[Security(name: 'cookieAuth')]
    public function update(Request $request, EntityManagerInterface $em, NormalizerInterface $normalizer,
                           FinancialSupportCollectionService $financialSupportCollectionService): JsonResponse
    {
        $financialSupportCollection = $em->getRepository(FinancialSupportCollection::class)
            ->find($request->attributes->get('id'));

        $payload = json_decode($request->getContent(), true);

        if(($errors = $financialSupportCollectionService->validateFinancialSupportCollectionPayload($payload)) !== true) {
            return $this->json($errors, 400);
        }

        $financialSupportCollection = $financialSupportCollectionService->updateFinancialSupportCollection($financialSupportCollection, $payload);

        $result = $normalizer->normalize($financialSupportCollection, null, [
            'groups' => ['id', 'financial_support_collection'],
        ]);

        return $this->json($result);
    }

    #[Route(path: '/{id}', name: 'delete', methods: ['DELETE'])]
    #[IsGranted('ROLE_EDITOR')]
    #[OA\Response(
        response: 200,
        description: 'Delete a financial support collection',
        content: new OA\JsonContent(
            type: 'array',
            items: new OA\Items(type: 'string'),
            default: []
        )
    )]
    #[OA\Tag(name: 'Financial Support Collections')]
    #[Security(name: 'cookieAuth')]
    public function delete(Request $request, EntityManagerInterface $em, NormalizerInterface $normalizer,
                           FinancialSupportCollectionService $financialSupportCollectionService): JsonResponse
    {
        $financialSupportCollection = $em->getRepository(FinancialSupportCollection::class)
            ->find($request->attributes->get('id'));

        $financialSupportCollectionService->deleteFinancialSupportCollection($financialSupportCollection);

        return $this->json([]);
    }

    #[Route(path: '/public/{id}', name: 'public', methods: ['GET'])]
    #[OA\Response(
        response: 200,
        description: 'Returns financial supports for a given financial support collection',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'title', type: 'string'),
                new OA\Property(
                    property: 'financialSupports',
                    type: 'array',
                    items: new OA\Items(ref: new Model(type: FinancialSupport::class, groups: ['id', 'financial_support']))
                ),
            ],
            type: 'object'
        )
    )]
    #[OA\Tag(name: 'Financial Support Collections')]
    public function publicAction(Request $request, EntityManagerInterface $em, NormalizerInterface $normalizer): JsonResponse
    {
        $financialSupportCollection = $em
            ->getRepository(FinancialSupportCollection::class)
            ->find($request->attributes->get('id'));

        if(!$financialSupportCollection) {
            throw $this->createNotFoundException();
        }

        $result = [
            'title' => $financialSupportCollection->getTitle(),
            'financialSupports' => [],
        ];

        if(!$financialSupportCollection->getIsDynamic()) {

            foreach($financialSupportCollection->getSelection() as $selection) {

                $financialSupport = $em->getRepository(FinancialSupport::class)
                    ->find($selection['id']);

                if(!$financialSupport || !$financialSupport->getIsPublic()) {
                    continue;
                }

                $result['financialSupports'][] = $normalizer->normalize($financialSupport, null, [
                    'groups' => ['id', 'financial_support'],
                ]);

            }

            return $this->json($result);

        }

        $qb = $em->getRepository(FinancialSupport::class)
            ->createQueryBuilder('financialSupport')
            ->select('DISTINCT financialSupport')
            ->andWhere('financialSupport.isPublic = TRUE')
            ->addOrderBy('financialSupport.position', \SortDirection::Ascending)
        ;

        foreach($financialSupportCollection->getFilters() as $key => $filter) {

            if($filter['type'] === 'projectType') {
                $qb->leftJoin('financialSupport.projectTypes', 'projectType'.$key);
                $qb->andWhere(':projectType'.$key.' = projectType'.$key.'.name');
                $qb->setParameter('projectType'.$key, $filter['value']);
            }

            if($filter['type'] === 'beneficiary') {
                $qb->leftJoin('financialSupport.beneficiaries', 'beneficiary'.$key);
                $qb->andWhere(':beneficiary'.$key.' = beneficiary'.$key.'.name');
                $qb->setParameter('beneficiary'.$key, $filter['value']);
            }

            if($filter['type'] === 'topic') {
                $qb->leftJoin('financialSupport.topics', 'topic'.$key);
                $qb->andWhere(':topic'.$key.' = topic'.$key.'.name');
                $qb->setParameter('topic'.$key, $filter['value']);
            }

            if($filter['type'] === 'instrument') {
                $qb->leftJoin('financialSupport.instruments', 'instrument'.$key);
                $qb->andWhere(':instrument'.$key.' = instrument'.$key.'.name');
                $qb->setParameter('instrument'.$key, $filter['value']);
            }

            if($filter['type'] === 'geographicRegion') {
                $qb->leftJoin('financialSupport.geographicRegions', 'geographicRegion'.$key);
                $qb->andWhere(':geographicRegion'.$key.' = geographicRegion'.$key.'.name');
                $qb->setParameter('geographicRegion'.$key, $filter['value']);
            }

            if($filter['type'] === 'state') {
                $qb->leftJoin('financialSupport.states', 'state'.$key);
                $qb->andWhere('(:state'.$key.' = state'.$key.'.name OR state'.$key.' IS NULL)');
                $qb->setParameter('state'.$key, $filter['value']);
            }

        }

        $financialSupports = $qb->getQuery()->getResult();

        foreach($financialSupports as $financialSupport) {

            $result['financialSupports'][] = $normalizer->normalize($financialSupport, null, [
                'groups' => ['id', 'financial_support'],
            ]);

        }

        return $this->json($result);

    }

}
