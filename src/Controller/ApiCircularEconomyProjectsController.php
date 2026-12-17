<?php

namespace App\Controller;

use App\Service\CircularEconomyProjectService;
use App\Util\PvTrans;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;
use Nelmio\ApiDocBundle\Attribute\Model;
use Nelmio\ApiDocBundle\Attribute\Security;
use OpenApi\Attributes as OA;
use App\Entity\Inbox;
use App\Entity\CircularEconomyProject;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

#[Route(path: '/api/v1/circular-economy-projects', name: 'api_circular_economy_projects_')]
class ApiCircularEconomyProjectsController extends AbstractController
{
    use QueryParameterTrait;

    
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
        name: 'startDate[]',
        description: 'Include only projects with given start dates (+1 year)',
        in: 'query',
        required: false,
        schema: new OA\Schema(type: 'array', items: new OA\Items(type: 'string', format: 'date')),
        style: 'deepObject',
    )]
    #[OA\Parameter(
        name: 'endDate[]',
        description: 'Include only projects with given end dates (+1 year)',
        in: 'query',
        required: false,
        schema: new OA\Schema(type: 'array', items: new OA\Items(type: 'string', format: 'date')),
    )]
    #[OA\Parameter(
        name: 'state[]',
        description: 'Include only specific states (both name or id are valid values)',
        in: 'query',
        required: false,
        schema: new OA\Schema(type: 'array', items: new OA\Items(type: 'string')),
    )]
    #[OA\Parameter(
        name: 'excludeState[]',
        description: 'Exclude specific states (both name or id are valid values)',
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
        name: 'excludeTopic[]',
        description: 'Exclude specific topics (both name or id are valid values)',
        in: 'query',
        required: false,
        schema: new OA\Schema(type: 'array', items: new OA\Items(type: 'string')),
    )]
    #[OA\Parameter(
        name: 'instrument[]',
        description: 'Include only specific instruments (both name or id are valid values)',
        in: 'query',
        required: false,
        schema: new OA\Schema(type: 'array', items: new OA\Items(type: 'string')),
    )]
    #[OA\Parameter(
        name: 'excludeInstrument[]',
        description: 'Exclude specific instruments (both name or id are valid values)',
        in: 'query',
        required: false,
        schema: new OA\Schema(type: 'array', items: new OA\Items(type: 'string')),
    )]
    #[OA\Parameter(
        name: 'geographicRegion[]',
        description: 'Include only specific geographic regions (both name or id are valid values)',
        in: 'query',
        required: false,
        schema: new OA\Schema(type: 'array', items: new OA\Items(type: 'string')),
    )]
    #[OA\Parameter(
        name: 'excludeGeographicRegion[]',
        description: 'Exclude specific geographic regions (both name or id are valid values)',
        in: 'query',
        required: false,
        schema: new OA\Schema(type: 'array', items: new OA\Items(type: 'string')),
    )]
    #[OA\Parameter(
        name: 'businessSector[]',
        description: 'Include only specific business sectors (both name or id are valid values)',
        in: 'query',
        required: false,
        schema: new OA\Schema(type: 'array', items: new OA\Items(type: 'string')),
    )]
    #[OA\Parameter(
        name: 'excludeBusinessSector[]',
        description: 'Exclude specific business sectors (both name or id are valid values)',
        in: 'query',
        required: false,
        schema: new OA\Schema(type: 'array', items: new OA\Items(type: 'string')),
    )]
    #[OA\Parameter(
        name: 'status[]',
        description: 'Return projects by status',
        in: 'query',
        required: false,
        schema: new OA\Schema(type: 'string', enum: ['public', 'draft']),
    )]
    #[OA\Parameter(
        name: 'randomize',
        description: 'Randomize projects by a frequently updated random seed',
        in: 'query',
        required: false,
        schema: new OA\Schema(type: 'integer', enum: [0, 1]),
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
        description: 'Returns all projects',
        content: new OA\JsonContent(
            type: 'array',
            items: new OA\Items(ref: new Model(type: CircularEconomyProject::class, groups: ['id', 'circular_economy_project']))
        )
    )]
    #[OA\Tag(name: 'Circular Economy Projects')]
    public function index(Request $request, EntityManagerInterface $em, NormalizerInterface $normalizer): JsonResponse
    {
        $qb = $em->createQueryBuilder();
        
        $qb
            ->select('DISTINCT p')
            ->from(CircularEconomyProject::class, 'p')
        ;
        
        if(!$this->isGranted('ROLE_EDITOR')) {
            $qb->andWhere('p.isPublic = TRUE');
        }

        if($this->queryParam($request, 'ids') && !is_array($this->queryParam($request, 'ids'))) {
            $qb
                ->andWhere('p.id IN (:ids)')
                ->setParameter('ids', array_map('trim', explode(',', $this->queryParam($request, 'ids'))))
            ;
        }

        if($this->queryParam($request, 'ids') && is_array($this->queryParam($request, 'ids'))) {
            $qb
                ->andWhere('p.id IN (:ids)')
                ->setParameter('ids', $this->queryParam($request, 'ids'))
            ;
        }

        if($this->queryParam($request, 'type') && is_array($this->queryParam($request, 'type'))) {
            $qb
                ->andWhere('p.type IN (:types)')
                ->setParameter('types', $this->queryParam($request, 'type'))
            ;
        }
        
        if($this->queryParam($request, 'term')) {
            $qb
                ->andWhere('(p.title LIKE :term OR p.description LIKE :term OR p.translations LIKE :term)')
                ->setParameter('term', '%'.$this->queryParam($request, 'term').'%');
        }
        
        if($this->queryParam($request, 'startDate') && is_array($this->queryParam($request, 'startDate')) && count($this->queryParam($request, 'startDate'))) {

            $startDateQuery = [];

            foreach($this->queryParam($request, 'startDate') as $key => $startDate) {
                $startDateFrom = new \DateTime($startDate);
                $startDateTo = (new \DateTime($startDate))->modify('+1 year');
                $startDateQuery[] = '(p.startDate >= :startDateFrom'.$key.' AND p.startDate < :startDateTo'.$key.')';
                $qb
                    ->setParameter('startDateFrom'.$key, $startDateFrom, Types::DATETIME_MUTABLE)
                    ->setParameter('startDateTo'.$key, $startDateTo, Types::DATETIME_MUTABLE)
                ;
            }

            $qb->andWhere(implode(' OR ', $startDateQuery));

        }
        
        if($this->queryParam($request, 'endDate') && is_array($this->queryParam($request, 'endDate')) && count($this->queryParam($request, 'endDate'))) {

            $endDateQuery = [];

            foreach($this->queryParam($request, 'endDate') as $key => $endDate) {
                $endDateFrom = new \DateTime($endDate);
                $endDateTo = (new \DateTime($endDate))->modify('+1 year');
                $endDateQuery[] = '(p.endDate >= :endDateFrom'.$key.' AND p.endDate < :endDateTo'.$key.')';
                $qb
                    ->setParameter('endDateFrom'.$key, $endDateFrom, Types::DATETIME_MUTABLE)
                    ->setParameter('endDateTo'.$key, $endDateTo, Types::DATETIME_MUTABLE)
                ;
            }

            $qb->andWhere(implode(' OR ', $endDateQuery));

        }
        
        if($this->queryParam($request, 'state') && is_array($this->queryParam($request, 'state')) && count($this->queryParam($request, 'state'))) {
            foreach($this->queryParam($request, 'state') as $key => $state) {
                $qb
                    ->leftJoin('p.states', 'state'.$key)
                    ->andWhere('state'.$key.'.name = :state'.$key.' OR state'.$key.'.id = :stateId'.$key)
                    ->setParameter('state'.$key, $state)
                    ->setParameter('stateId'.$key, $state)
                ;
            }
        }

        if ($this->queryParam($request, 'excludeState') && is_array($this->queryParam($request, 'excludeState')) && count($this->queryParam($request, 'excludeState'))) {
            $excludedStates = $this->queryParam($request, 'excludeState');

            $qb
                ->leftJoin('p.states', 'excludeState')
                ->groupBy('p.id')
                ->having('SUM(CASE WHEN excludeState.id IN (:excludedStates) OR excludeState.name IN (:excludedStates) THEN 1 ELSE 0 END) = 0')
                ->setParameter('excludedStates', $excludedStates);
        }

        if($this->queryParam($request, 'topic') && is_array($this->queryParam($request, 'topic')) && count($this->queryParam($request, 'topic'))) {
            foreach($this->queryParam($request, 'topic') as $key => $topic) {
                $qb
                    ->leftJoin('p.topics', 'topic'.$key)
                    ->andWhere('topic'.$key.'.name = :topic'.$key.' OR topic'.$key.'.id = :topicId'.$key)
                    ->setParameter('topic'.$key, $topic)
                    ->setParameter('topicId'.$key, $topic)
                ;
            }
        }

        if ($this->queryParam($request, 'excludeTopic') && is_array($this->queryParam($request, 'excludeTopic')) && count($this->queryParam($request, 'excludeTopic'))) {
            $excludedTopics = $this->queryParam($request, 'excludeTopic');

            $qb
                ->leftJoin('p.topics', 'excludeTopic')
                ->groupBy('p.id')
                ->having('SUM(CASE WHEN excludeTopic.id IN (:excludedTopics) OR excludeTopic.name IN (:excludedTopics) THEN 1 ELSE 0 END) = 0')
                ->setParameter('excludedTopics', $excludedTopics);
        }

        if($this->queryParam($request, 'instrument') && is_array($this->queryParam($request, 'instrument')) && count($this->queryParam($request, 'instrument'))) {

            $instrumentQuery = [];

            foreach($this->queryParam($request, 'instrument') as $key => $instrument) {

                $instrumentQuery[] = 'instrument'.$key.'.name = :instrument'.$key.' OR instrument'.$key.'.id = :instrumentId'.$key;

                $qb
                    ->leftJoin('p.instruments', 'instrument'.$key)
                    ->setParameter('instrument'.$key, $instrument)
                    ->setParameter('instrumentId'.$key, $instrument)
                ;
            }

            $qb
                ->andWhere(implode(' OR ', $instrumentQuery))
            ;
        }

        if ($this->queryParam($request, 'excludeInstrument') && is_array($this->queryParam($request, 'excludeInstrument')) && count($this->queryParam($request, 'excludeInstrument'))) {
            $excludeInstruments = $this->queryParam($request, 'excludeInstrument');

            $qb
                ->leftJoin('p.instruments', 'excludeInstrument')
                ->groupBy('p.id')
                ->having('SUM(CASE WHEN excludeInstrument.id IN (:excludedInstruments) OR excludeInstrument.name IN (:excludedInstruments) THEN 1 ELSE 0 END) = 0')
                ->setParameter('excludeInstruments', $excludeInstruments);
        }

        if($this->queryParam($request, 'geographicRegion') && is_array($this->queryParam($request, 'geographicRegion')) && count($this->queryParam($request, 'geographicRegion'))) {
            foreach($this->queryParam($request, 'geographicRegion') as $key => $geographicRegion) {
                $qb
                    ->leftJoin('p.geographicRegions', 'geographicRegion'.$key)
                    ->andWhere('geographicRegion'.$key.'.name = :geographicRegion'.$key.' OR geographicRegion'.$key.'.id = :geographicRegionId'.$key)
                    ->setParameter('geographicRegion'.$key, $geographicRegion)
                    ->setParameter('geographicRegionId'.$key, $geographicRegion)
                ;
            }
        }

        if ($this->queryParam($request, 'excludeGeographicRegion') && is_array($this->queryParam($request, 'excludeGeographicRegion')) && count($this->queryParam($request, 'excludeGeographicRegion'))) {
            $excludedGeographicRegions = $this->queryParam($request, 'excludeGeographicRegion');

            $qb
                ->leftJoin('p.geographicRegions', 'excludeGeographicRegion')
                ->groupBy('p.id')
                ->having('SUM(CASE WHEN excludeGeographicRegion.id IN (:excludedGeographicRegions) OR excludeGeographicRegion.name IN (:excludedGeographicRegions) THEN 1 ELSE 0 END) = 0')
                ->setParameter('excludedRegions', $excludedGeographicRegions);
        }

        if($this->queryParam($request, 'businessSector') && is_array($this->queryParam($request, 'businessSector')) && count($this->queryParam($request, 'businessSector'))) {
            foreach($this->queryParam($request, 'businessSector') as $key => $businessSector) {
                $qb
                    ->leftJoin('p.businessSectors', 'businessSector'.$key)
                    ->andWhere('businessSector'.$key.'.name = :businessSector'.$key.' OR businessSector'.$key.'.id = :businessSectorId'.$key)
                    ->setParameter('businessSector'.$key, $businessSector)
                    ->setParameter('businessSectorId'.$key, $businessSector)
                ;
            }
        }

        if ($this->queryParam($request, 'excludeBusinessSector') && is_array($this->queryParam($request, 'excludeBusinessSector')) && count($this->queryParam($request, 'excludeBusinessSector'))) {
            $excludedBusinessSectors = $this->queryParam($request, 'excludeBusinessSector');

            $qb
                ->leftJoin('p.businessSectors', 'excludeBusinessSector')
                ->groupBy('p.id')
                ->having('SUM(CASE WHEN excludeBusinessSector.id IN (:excludedBusinessSectors) OR excludeBusinessSector.name IN (:excludedBusinessSectors) THEN 1 ELSE 0 END) = 0')
                ->setParameter('excludedBusinessSectors', $excludedBusinessSectors);
        }

        if($this->queryParam($request, 'tag') && is_array($this->queryParam($request, 'tag')) && count($this->queryParam($request, 'tag'))) {
            foreach($this->queryParam($request, 'tag') as $key => $tag) {
                $qb
                    ->leftJoin('p.tags', 'tag'.$key)
                    ->andWhere('tag'.$key.'.name = :tag'.$key.' OR tag'.$key.'.id = :tagId'.$key)
                    ->setParameter('tag'.$key, $tag)
                    ->setParameter('tagId'.$key, $tag)
                ;
            }
        }

        if ($this->queryParam($request, 'excludeTag') && is_array($this->queryParam($request, 'excludeTag')) && count($this->queryParam($request, 'excludeTag'))) {
            $excludedTags = $this->queryParam($request, 'excludeTag');

            $qb
                ->leftJoin('p.tags', 'excludeTag')
                ->groupBy('p.id')
                ->having('SUM(CASE WHEN excludeTag.id IN (:excludedTags) OR excludeTag.name IN (:excludedTags) THEN 1 ELSE 0 END) = 0')
                ->setParameter('excludedTags', $excludedTags);
        }

        if($this->queryParam($request, 'status') && is_array($this->queryParam($request, 'status')) && count($this->queryParam($request, 'status'))) {

            $statusQuery = [];

            foreach($this->queryParam($request, 'status') as $key => $status) {

                $statusQuery[] = 'p.isPublic = :isPublic'.$key;

                $qb
                    ->setParameter('isPublic'.$key, $status === 'public')
                ;
            }

            $qb
                ->andWhere(implode(' OR ', $statusQuery))
            ;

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
                    ->addOrderBy('p.'.$orderBy, $direction)
                ;

            }

        } else if ($this->queryParam($request, 'randomize')) {
            $qb
                ->addOrderBy('RAND(:timeIntervalSeed)')
                ->setParameter('timeIntervalSeed', intval(date('Ymd')))
            ;
        } else {
            $qb
                ->addOrderBy('p.id', \SortDirection::Descending)
            ;
        }
        
        if($this->queryParam($request, 'limit')) {
            $qb->setMaxResults($this->queryParam($request, 'limit'));
        }
        
        if($this->queryParam($request, 'offset')) {
            $qb->setFirstResult($this->queryParam($request, 'offset'));
        }
        
        $projects = $qb->getQuery()->getResult();

        $result = $normalizer->normalize($projects, null, [
            'groups' => ['id', 'circular_economy_project', 'topic', 'program', 'instrument', 'state', 'country', 'geographic_region', 'business_sector'],
        ]);

        return $this->json($result);
    }
    
    #[Route(path: '/{id}', name: 'get', methods: ['GET'])]
    #[OA\Response(
        response: 200,
        description: 'Returns a single project',
        content: new OA\JsonContent(
            ref: new Model(type: CircularEconomyProject::class, groups: ['id', 'circular_economy_project'])
        )
    )]
    #[OA\Tag(name: 'Circular Economy Projects')]
    public function find(Request $request, EntityManagerInterface $em, NormalizerInterface $normalizer): JsonResponse
    {
        $project = $em->getRepository(CircularEconomyProject::class)
            ->find($request->attributes->get('id'));

        $result = $normalizer->normalize($project, null, [
            'groups' => ['id', 'circular_economy_project', 'topic', 'program', 'instrument', 'state', 'country', 'geographic_region', 'business_sector'],
        ]);

        return $this->json($result);
    }
    
    #[Route(path: '', name: 'create', methods: ['POST'])]
    #[IsGranted('ROLE_EDITOR')]
    #[OA\Response(
        response: 200,
        description: 'Create a project',
        content: new OA\JsonContent(
            ref: new Model(type: CircularEconomyProject::class, groups: ['id', 'circular_economy_project'])
        )
    )]
    #[OA\Tag(name: 'Circular Economy Projects')]
    #[Security(name: 'cookieAuth')]
    public function create(Request $request, EntityManagerInterface $em, NormalizerInterface $normalizer, CircularEconomyProjectService $circularEconomyProjectService): JsonResponse
    {
        $payload = json_decode($request->getContent(), true);

        if(($errors = $circularEconomyProjectService->validateCircularEconomyProjectPayload($payload)) !== true) {
            return $this->json($errors, 400);
        }

        $project = $circularEconomyProjectService->createCircularEconomyProject($payload);

        $result = $normalizer->normalize($project, null, [
            'groups' => ['id', 'circular_economy_project'],
        ]);

        return $this->json($result);
    }
    
    #[Route(path: '/{id}', name: 'update', methods: ['PUT'])]
    #[IsGranted('ROLE_EDITOR')]
    #[OA\Response(
        response: 200,
        description: 'Update a project',
        content: new OA\JsonContent(
            ref: new Model(type: CircularEconomyProject::class, groups: ['id', 'circular_economy_project'])
        )
    )]
    #[OA\Tag(name: 'Circular Economy Projects')]
    #[Security(name: 'cookieAuth')]
    public function update(Request $request, EntityManagerInterface $em, NormalizerInterface $normalizer,
                           CircularEconomyProjectService $circularEconomyProjectService): JsonResponse
    {
        $project = $em->getRepository(CircularEconomyProject::class)
            ->find($request->attributes->get('id'));

        $payload = json_decode($request->getContent(), true);

        if(($errors = $circularEconomyProjectService->validateCircularEconomyProjectPayload($payload)) !== true) {
            return $this->json($errors, 400);
        }

        $project = $circularEconomyProjectService->updateCircularEconomyProject($project, $payload);

        $result = $normalizer->normalize($project, null, [
            'groups' => ['id', 'circular_economy_project'],
        ]);

        return $this->json($result);
    }
    
    #[Route(path: '/{id}', name: 'delete', methods: ['DELETE'])]
    #[IsGranted('ROLE_EDITOR')]
    #[OA\Response(
        response: 200,
        description: 'Delete a project',
        content: new OA\JsonContent(
            type: 'array',
            items: new OA\Items(type: 'string'),
            default: []
        )
    )]
    #[OA\Tag(name: 'Circular Economy Projects')]
    #[Security(name: 'cookieAuth')]
    public function delete(Request $request, EntityManagerInterface $em, NormalizerInterface $normalizer, CircularEconomyProjectService $circularEconomyProjectService): JsonResponse
    {
        $project = $em->getRepository(CircularEconomyProject::class)
            ->find($request->attributes->get('id'));

        $circularEconomyProjectService->deleteCircularEconomyProject($project);

        return $this->json([]);
    }
    
}