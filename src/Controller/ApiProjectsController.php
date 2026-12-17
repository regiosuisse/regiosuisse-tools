<?php

namespace App\Controller;

use App\Entity\File;
use App\Service\ChmosService;
use App\Service\ProjectService;
use App\Util\PvTrans;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;
use Mpdf\Mpdf;
use Nelmio\ApiDocBundle\Attribute\Model;
use Nelmio\ApiDocBundle\Attribute\Security;
use OpenApi\Attributes as OA;
use App\Entity\Inbox;
use App\Entity\Project;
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
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route(path: '/api/v1/projects', name: 'api_projects_')]
class ApiProjectsController extends AbstractController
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
        name: 'cooperation[]',
        description: 'Include only specific cooperations',
        in: 'query',
        required: false,
        schema: new OA\Schema(type: 'array', items: new OA\Items(type: 'string', enum: ['international', 'national', 'inter-cantonal', 'cantonal'])),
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
        name: 'tag[]',
        description: 'Include only specific tags (both name or id are valid values)',
        in: 'query',
        required: false,
        schema: new OA\Schema(type: 'array', items: new OA\Items(type: 'string')),
    )]
    #[OA\Parameter(
        name: 'excludeTag[]',
        description: 'Exclude specific tags (both name or id are valid values)',
        in: 'query',
        required: false,
        schema: new OA\Schema(type: 'array', items: new OA\Items(type: 'string')),
    )]
    #[OA\Parameter(
        name: 'program[]',
        description: 'Include only specific programs (both name or id are valid values)',
        in: 'query',
        required: false,
        schema: new OA\Schema(type: 'array', items: new OA\Items(type: 'string')),
    )]
    #[OA\Parameter(
        name: 'excludeProgram[]',
        description: 'Exclude specific programs (both name or id are valid values)',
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
            items: new OA\Items(ref: new Model(type: Project::class, groups: ['id', 'project']))
        )
    )]
    #[OA\Tag(name: 'Projects')]
    public function index(Request $request, EntityManagerInterface $em, NormalizerInterface $normalizer): JsonResponse
    {
        $qb = $em->createQueryBuilder();
        
        $qb
            ->select('DISTINCT p')
            ->from(Project::class, 'p')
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
        
        if($this->queryParam($request, 'term')) {
            $qb
                ->andWhere('(p.searchIndex LIKE :term OR p.title LIKE :term OR p.description LIKE :term OR p.translations LIKE :term)')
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
        
        if($this->queryParam($request, 'cooperation') && is_array($this->queryParam($request, 'cooperation')) && count($this->queryParam($request, 'cooperation'))) {

            $cooperationQuery = [];

            $qb
                ->leftJoin('p.programs', 'programCooperation')
            ;

            foreach($this->queryParam($request, 'cooperation') as $key => $cooperation) {

                if($cooperation === 'international') {
                    $cooperationQuery[] = 'programCooperation.name = :programInternationalCooperationA'.$key.' OR programCooperation.name = :programInternationalCooperationB'.$key;
                    $qb
                        ->setParameter('programInternationalCooperationA'.$key, 'ESPON')
                        ->setParameter('programInternationalCooperationB'.$key, 'Interreg')
                    ;
                }

                if($cooperation === 'national') {
                    $cooperationQuery[] = 'SIZE(p.states) = 0 OR SIZE(p.states) >= 26';
                }

                if($cooperation === 'inter-cantonal') {
                    $cooperationQuery[] = 'SIZE(p.states) > 1 AND SIZE(p.states) < 26';
                }

                if($cooperation === 'cantonal') {
                    $cooperationQuery[] = 'SIZE(p.states) = 1';
                }

            }

            $qb->andWhere(implode(' OR ', $cooperationQuery));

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

        if($this->queryParam($request, 'tag') && is_array($this->queryParam($request, 'tag')) && count($this->queryParam($request, 'tag'))) {
            foreach($this->queryParam($request, 'tag') as $key => $topic) {
                $qb
                    ->leftJoin('p.tags', 'tag'.$key)
                    ->andWhere('tag'.$key.'.name = :tag'.$key.' OR tag'.$key.'.id = :tagId'.$key)
                    ->setParameter('tag'.$key, $topic)
                    ->setParameter('tagId'.$key, $topic)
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

        if($this->queryParam($request, 'program') && is_array($this->queryParam($request, 'program')) && count($this->queryParam($request, 'program'))) {

            $programQuery = [];

            foreach($this->queryParam($request, 'program') as $key => $program) {

                $programQuery[] = 'program'.$key.'.name = :program'.$key.' OR program'.$key.'.id = :programId'.$key;

                $qb
                    ->leftJoin('p.programs', 'program'.$key)
                    ->setParameter('program'.$key, $program)
                    ->setParameter('programId'.$key, $program)
                ;
            }

            $qb
                ->andWhere(implode(' OR ', $programQuery))
            ;
        }

        if ($this->queryParam($request, 'excludeProgram') && is_array($this->queryParam($request, 'excludeProgram')) && count($this->queryParam($request, 'excludeProgram'))) {
            $excludedPrograms = $this->queryParam($request, 'excludeProgram');

            $qb
                ->leftJoin('p.programs', 'excludeProgram')
                ->groupBy('p.id')
                ->having('SUM(CASE WHEN excludeProgram.id IN (:excludedPrograms) OR excludeProgram.name IN (:excludedPrograms) THEN 1 ELSE 0 END) = 0')
                ->setParameter('excludedPrograms', $excludedPrograms);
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
                ->addOrderBy('SUBSTRING(p.startDate, 1, 4)', \SortDirection::Descending)
                ->addOrderBy('p.random', \SortDirection::Descending)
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
            'groups' => ['id', 'project', 'topic', 'program', 'instrument', 'state', 'country', 'geographic_region', 'business_sector'],
        ]);

        return $this->json($result);
    }
    
    #[Route(path: '/{id}', name: 'get', methods: ['GET'])]
    #[OA\Response(
        response: 200,
        description: 'Returns a single project',
        content: new OA\JsonContent(
            ref: new Model(type: Project::class, groups: ['id', 'project'])
        )
    )]
    #[OA\Tag(name: 'Projects')]
    public function find(Request $request, EntityManagerInterface $em, NormalizerInterface $normalizer): JsonResponse
    {
        $project = $em->getRepository(Project::class)
            ->find($request->attributes->get('id'));

        $result = $normalizer->normalize($project, null, [
            'groups' => ['id', 'project', 'topic', 'program', 'instrument', 'state', 'country', 'geographic_region', 'business_sector'],
        ]);

        return $this->json($result);
    }
    
    #[Route(path: '', name: 'create', methods: ['POST'])]
    #[IsGranted('ROLE_EDITOR')]
    #[OA\Response(
        response: 200,
        description: 'Create a project',
        content: new OA\JsonContent(
            ref: new Model(type: Project::class, groups: ['id', 'project'])
        )
    )]
    #[OA\Tag(name: 'Projects')]
    #[Security(name: 'cookieAuth')]
    public function create(Request $request, EntityManagerInterface $em, NormalizerInterface $normalizer, ProjectService $projectService): JsonResponse
    {
        $payload = json_decode($request->getContent(), true);

        if(($errors = $projectService->validateProjectPayload($payload)) !== true) {
            return $this->json($errors, 400);
        }

        if(array_key_exists('addToInbox', $payload) && $payload['addToInbox']) {

            $inbox = new Inbox();
            $inbox->setCreatedAt(new \DateTime());
            $inbox->setSource('regiosuisse');
            $inbox->setType('project');
            $inbox->setIsMerged(false);
            $inbox->setStatus('new');

            if(array_key_exists('inboxId', $payload) && $payload['inboxId']) {
                $inbox = $em->getRepository(Inbox::class)->find($payload['inboxId']);
                $inbox->setUpdatedAt(new \DateTime());
            }

            $inbox->setTitle($payload['title']);
            $inbox->setData($payload);

            unset($payload['addToInbox']);
            unset($payload['inboxId']);

            $payload['startDate'] = $payload['startDate'] ? (date('Y-m-d H:i:s', strtotime($payload['startDate']))) : null;
            $payload['endDate'] = $payload['endDate'] ? (date('Y-m-d H:i:s', strtotime($payload['endDate']))) : null;

            $inbox->setNormalizedData($payload);
            $inbox->setCreatedAt(new \DateTime());

            $em->persist($inbox);
            $em->flush();

            $payload['inboxId'] = $inbox->getId();

            $result = $normalizer->normalize($inbox, null, [
                'groups' => ['id', 'inbox'],
            ]);

            return $this->json($result);

        }

        $project = $projectService->createProject($payload);

        $result = $normalizer->normalize($project, null, [
            'groups' => ['id', 'project'],
        ]);

        return $this->json($result);
    }
    
    #[Route(path: '/{id}', name: 'update', methods: ['PUT'])]
    #[IsGranted('ROLE_EDITOR')]
    #[OA\Response(
        response: 200,
        description: 'Update a project',
        content: new OA\JsonContent(
            ref: new Model(type: Project::class, groups: ['id', 'project'])
        )
    )]
    #[OA\Tag(name: 'Projects')]
    #[Security(name: 'cookieAuth')]
    public function update(Request $request, EntityManagerInterface $em, NormalizerInterface $normalizer,
                           ProjectService $projectService): JsonResponse
    {
        $project = $em->getRepository(Project::class)
            ->find($request->attributes->get('id'));

        $payload = json_decode($request->getContent(), true);

        if(($errors = $projectService->validateProjectPayload($payload)) !== true) {
            return $this->json($errors, 400);
        }

        if(array_key_exists('addToInbox', $payload) && $payload['addToInbox']) {

            $inbox = new Inbox();
            $inbox->setCreatedAt(new \DateTime());
            $inbox->setSource('regiosuisse');
            $inbox->setType('project');
            $inbox->setIsMerged(false);
            $inbox->setStatus('update');

            if(array_key_exists('inboxId', $payload) && $payload['inboxId']) {
                $inbox = $em->getRepository(Inbox::class)->find($payload['inboxId']);
                $inbox->setUpdatedAt(new \DateTime());
            }

            $inbox->setInternalId($request->attributes->get('id'));
            $inbox->setTitle($payload['title']);
            $inbox->setData($payload);

            unset($payload['addToInbox']);
            unset($payload['inboxId']);

            $payload['startDate'] = $payload['startDate'] ? (date('Y-m-d H:i:s', strtotime($payload['startDate']))) : null;
            $payload['endDate'] = $payload['endDate'] ? (date('Y-m-d H:i:s', strtotime($payload['endDate']))) : null;

            $inbox->setNormalizedData($payload);

            $em->persist($inbox);
            $em->flush();

            $payload['inboxId'] = $inbox->getId();

            $result = $normalizer->normalize($inbox, null, [
                'groups' => ['id', 'inbox'],
            ]);

            return $this->json($result);

        }

        $project = $projectService->updateProject($project, $payload);

        $result = $normalizer->normalize($project, null, [
            'groups' => ['id', 'project'],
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
    #[OA\Tag(name: 'Projects')]
    #[Security(name: 'cookieAuth')]
    public function delete(Request $request, EntityManagerInterface $em, NormalizerInterface $normalizer, ProjectService $projectService): JsonResponse
    {
        $project = $em->getRepository(Project::class)
            ->find($request->attributes->get('id'));

        $projectService->deleteProject($project);

        return $this->json([]);
    }

    #[Route(path: '.xlsx', name: 'xlsx', methods: ['GET'])]
    #[IsGranted('ROLE_EDITOR')]
    #[OA\Response(
        response: 200,
        description: 'Returns a file',
        content: new OA\MediaType(mediaType: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', schema: new OA\Schema(type: 'string', format: 'binary'))
    )]
    #[OA\Tag(name: 'Projects')]
    #[Security(name: 'cookieAuth')]
    public function xlsx(Request $request, EntityManagerInterface $em, NormalizerInterface $normalizer, ProjectService $projectService): Response
    {
        $projects = $em->getRepository(Project::class)
            ->findBy([], [
                'id' => 'ASC',
            ]);

        $spreadsheet = new Spreadsheet();
        $spreadsheet->removeSheetByIndex(0);

        foreach(['de', 'fr', 'it'] as $localeIndex => $locale) {

            $sheet = new Worksheet(null, 'Projekte - '.strtoupper($locale));
            $spreadsheet->addSheet($sheet, $localeIndex);

            $sheet = $spreadsheet->getSheet($localeIndex);

            $columns = [
                'ID' => 'A',
                'Status' => 'B',
                'Projektcode' => 'C',
                'Projekttitel' => 'D',
                'Beschreibung' => 'E',
                'Beschreibung (Formatiert)' => 'F',
                'Programme' => 'G',
                'Finanzierung' => 'H',
                'Themen' => 'I',
                'Geographische Regionen' => 'J',
                'Länder' => 'K',
                'Kantone' => 'L',
                'Projektkosten' => 'M',
                'Weitere Projektkosten' => 'N',
                'Start Datum' => 'O',
                'End Datum' => 'P',
                'Links' => 'Q',
                'Bilder' => 'R',
                'Dokumente' => 'S',
                'Videos' => 'T',
                'Kontakte' => 'U',
            ];

            $row = 1;

            foreach($columns as $columnLabel => $column) {
                $sheet->getColumnDimension($column)->setWidth(20);
                $sheet->setCellValue($column.$row, $columnLabel);
            }

            $sheet->getColumnDimension($columns['Beschreibung'])->setWidth(100);
            $sheet->getColumnDimension($columns['Beschreibung (Formatiert)'])->setWidth(100);
            $sheet->getColumnDimension($columns['Themen'])->setWidth(60);
            $sheet->getColumnDimension($columns['Links'])->setWidth(60);
            $sheet->getColumnDimension($columns['Bilder'])->setWidth(60);
            $sheet->getColumnDimension($columns['Dokumente'])->setWidth(60);
            $sheet->getColumnDimension($columns['Videos'])->setWidth(60);
            $sheet->getColumnDimension($columns['Kontakte'])->setWidth(60);

            $row++;

            /** @var Project $project */
            foreach($projects as $project) {
                $sheet->setCellValue($columns['ID'].$row, $project->getId());
                $sheet->setCellValue($columns['Status'].$row, $project->getIsPublic() ? 'Öffentlich' : 'Entwurf');
                $sheet->setCellValue($columns['Projektcode'].$row, $project->getProjectCode());
                $sheet->setCellValue($columns['Projekttitel'].$row, PvTrans::trans($project, 'title', $locale));
                $sheet->setCellValue($columns['Beschreibung'].$row, html_entity_decode(strip_tags(PvTrans::trans($project, 'description', $locale) ?: '')));
                $sheet->setCellValue($columns['Beschreibung (Formatiert)'].$row, PvTrans::trans($project, 'description', $locale));

                $entities = [];
                foreach($project->getPrograms() as $entity) {
                    $entities[] = PvTrans::trans($entity, 'name', $locale);
                }
                $sheet->setCellValue($columns['Programme'].$row, implode(', ', $entities));

                $entities = [];
                foreach($project->getInstruments() as $entity) {
                    $entities[] = PvTrans::trans($entity, 'name', $locale);
                }
                $sheet->setCellValue($columns['Finanzierung'].$row, implode(', ', $entities));

                $entities = [];
                foreach($project->getTopics() as $entity) {
                    $entities[] = PvTrans::trans($entity, 'name', $locale);
                }
                $sheet->setCellValue($columns['Themen'].$row, implode(', ', $entities));

                $entities = [];
                foreach($project->getGeographicRegions() as $entity) {
                    $entities[] = PvTrans::trans($entity, 'name', $locale);
                }
                $sheet->setCellValue($columns['Geographische Regionen'].$row, implode(', ', $entities));

                $entities = [];
                foreach($project->getCountries() as $entity) {
                    $entities[] = PvTrans::trans($entity, 'name', $locale);
                }
                $sheet->setCellValue($columns['Länder'].$row, implode(', ', $entities));

                $entities = [];
                foreach($project->getStates() as $entity) {
                    $entities[] = PvTrans::trans($entity, 'name', $locale);
                }
                $sheet->setCellValue($columns['Kantone'].$row, implode(', ', $entities));

                $sheet->setCellValue($columns['Projektkosten'].$row, $project->getProjectCosts());

                $entities = [];

                foreach($project->getFinancing() as $financing) {
                    $financialMapping = [
                        'costsFederation' => 'Förderung Bund',
                        'costsCanton' => 'Förderung Kanton(e)',
                        'costsExternal' => 'Finanzierung Dritte',
                        'costsEU' => 'Gesamtkosten EU',
                    ];
                    if(!array_key_exists($financing['id'], $financialMapping)) {
                        continue;
                    }
                    $entities[] = $financialMapping[$financing['id']].': '.$financing['value'];
                }

                $sheet->setCellValue($columns['Weitere Projektkosten'].$row, implode(PHP_EOL, $entities));

                $sheet->setCellValue($columns['Start Datum'].$row, $project->getStartDate() ? $project->getStartDate()->format('d.m.Y') : '');
                $sheet->setCellValue($columns['End Datum'].$row, $project->getEndDate() ? $project->getEndDate()->format('d.m.Y') : '');

                $entities = [];
                foreach((PvTrans::trans($project, 'links', $locale) ?: []) as $entity) {
                    if(array_key_exists('url', $entity)) {
                        $entities[] = $entity['label'].': '.$entity['url'];
                    }
                }
                $sheet->setCellValue($columns['Links'].$row, implode(PHP_EOL, $entities));

                $entities = [];
                foreach((PvTrans::trans($project, 'files', $locale) ?: []) as $entity) {
                    $entities[] = $this->generateUrl('api_files_download', [
                        'id' => $entity['id'],
                        'extension' => $entity['extension'],
                    ], UrlGeneratorInterface::ABSOLUTE_URL);
                }
                $sheet->setCellValue($columns['Dokumente'].$row, implode(PHP_EOL, $entities));

                $entities = [];
                foreach($project->getImages() as $entity) {
                    $entities[] = $this->generateUrl('api_files_download', [
                        'id' => $entity['id'],
                        'extension' => $entity['extension'],
                    ], UrlGeneratorInterface::ABSOLUTE_URL);
                }
                $sheet->setCellValue($columns['Bilder'].$row, implode(PHP_EOL, $entities));

                $entities = [];
                foreach((PvTrans::trans($project, 'videos', $locale) ?: []) as $entity) {
                    if(array_key_exists('url', $entity)) {
                        $entities[] = $entity['label'].': '.$entity['url'];
                    }
                }
                $sheet->setCellValue($columns['Videos'].$row, implode(PHP_EOL, $entities));

                $entities = [];
                foreach((PvTrans::trans($project, 'contacts', $locale) ?: []) as $entity) {
                    $contact = '';

                    if(isset($entity['name']) && $entity['name']) {
                        $contact.= $entity['name'].PHP_EOL;
                    }

                    if(isset($entity['firstName']) && isset($entity['lastName']) && $entity['firstName'] && $entity['lastName']) {

                        if(isset($entity['title']) && $entity['title']) {
                            $contact.= $entity['title'].' ';
                        }

                        $contact.= $entity['firstName'].' '.$entity['lastName'].PHP_EOL;
                    }

                    if(isset($entity['role']) && $entity['role']) {
                        $contact.= $entity['role'].PHP_EOL;
                    }

                    if(isset($entity['street']) && $entity['street']) {
                        $contact.= $entity['street'].PHP_EOL;
                    }

                    if(isset($entity['zipCode']) && isset($entity['city']) && $entity['zipCode'] && $entity['city']) {
                        $contact.= $entity['zipCode'].' '.$entity['city'].PHP_EOL;
                    }

                    if(isset($entity['phone']) && $entity['phone']) {
                        $contact.= $entity['phone'].PHP_EOL;
                    }

                    if(isset($entity['email']) && $entity['email']) {
                        $contact.= $entity['email'].PHP_EOL;
                    }

                    if(isset($entity['website']) && $entity['website']) {
                        $contact.= $entity['website'].PHP_EOL;
                    }

                    if(!trim($contact)) {
                        continue;
                    }

                    $entities[] = $contact;
                }
                $sheet->setCellValue($columns['Kontakte'].$row, implode(PHP_EOL.PHP_EOL, $entities));

                $row++;
            }

        }

        $writer = new Xlsx($spreadsheet);

        $extension = 'xlsx';
        $fileName = 'Projekte-'.date('Y-m-d_H-i-s').'.'.$extension;

        $tmpFile = tempnam(sys_get_temp_dir(), $fileName);

        $writer->save($tmpFile);

        $response = $this->file($tmpFile, $fileName, ResponseHeaderBag::DISPOSITION_ATTACHMENT);

        $response->deleteFileAfterSend(true);

        return $response;
    }

    #[Route(path: '/geojson/{_locale}.json', name: 'geojson', methods: ['GET'])]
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
        name: 'cooperation[]',
        description: 'Include only specific cooperations',
        in: 'query',
        required: false,
        schema: new OA\Schema(type: 'array', items: new OA\Items(type: 'string', enum: ['international', 'national', 'inter-cantonal', 'cantonal'])),
    )]
    #[OA\Parameter(
        name: 'state[]',
        description: 'Include only specific states (both name or id are valid values)',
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
        name: 'tag[]',
        description: 'Include only specific tags (both name or id are valid values)',
        in: 'query',
        required: false,
        schema: new OA\Schema(type: 'array', items: new OA\Items(type: 'string')),
    )]
    #[OA\Parameter(
        name: 'program[]',
        description: 'Include only specific programs (both name or id are valid values)',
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
        name: 'geographicRegion[]',
        description: 'Include only specific geographic regions (both name or id are valid values)',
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
    #[OA\Response(
        response: 200,
        description: 'Returns geojson',
        content: new OA\JsonContent(
            type: 'array',
            items: new OA\Items(type: 'string'),
            default: []
        )
    )]
    #[OA\Tag(name: 'Projects')]
    public function geojson(Request $request, EntityManagerInterface $em,
                            NormalizerInterface $normalizer, CacheInterface $cache): JsonResponse
    {
        $query = $request->query->all();
        unset($query['limit']);
        unset($query['offset']);

        $key = json_encode($query);

        $geojson = $cache->get('projects.geojson.'.md5($key), function (ItemInterface $item) use ($em, $request, $normalizer, $query) {

            $item->expiresAfter(3600);

            $qb = $em->createQueryBuilder();

            $qb
                ->select('p')
                ->from(Project::class, 'p')
                ->andWhere('p.isPublic = :isPublic')
                ->setParameter('isPublic', true)
            ;

            if($this->queryParam($request, 'term')) {
                $qb
                    ->andWhere('(p.searchIndex LIKE :term OR p.title LIKE :term OR p.description LIKE :term OR p.translations LIKE :term)')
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

            if($this->queryParam($request, 'cooperation') && is_array($this->queryParam($request, 'cooperation')) && count($this->queryParam($request, 'cooperation'))) {

                $cooperationQuery = [];

                $qb
                    ->leftJoin('p.programs', 'programCooperation')
                ;

                foreach($this->queryParam($request, 'cooperation') as $key => $cooperation) {

                    if($cooperation === 'international') {
                        $cooperationQuery[] = 'programCooperation.name = :programInternationalCooperationA'.$key.' OR programCooperation.name = :programInternationalCooperationB'.$key;
                        $qb
                            ->setParameter('programInternationalCooperationA'.$key, 'ESPON')
                            ->setParameter('programInternationalCooperationB'.$key, 'Interreg')
                        ;
                    }

                    if($cooperation === 'national') {
                        $cooperationQuery[] = 'programCooperation.name = :programNationalCooperationA'.$key.' OR SIZE(p.states) = 0 OR SIZE(p.states) >= 26';
                        $qb
                            ->setParameter('programNationalCooperationA'.$key, 'Innotour')
                        ;
                    }

                    if($cooperation === 'inter-cantonal') {
                        $cooperationQuery[] = 'SIZE(p.states) > 1 AND SIZE(p.states) < 26';
                    }

                    if($cooperation === 'cantonal') {
                        $cooperationQuery[] = 'SIZE(p.states) = 1';
                    }

                }

                $qb->andWhere(implode(' OR ', $cooperationQuery));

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

            if($this->queryParam($request, 'tag') && is_array($this->queryParam($request, 'tag')) && count($this->queryParam($request, 'tag'))) {
                foreach($this->queryParam($request, 'tag') as $key => $topic) {
                    $qb
                        ->leftJoin('p.tags', 'tag'.$key)
                        ->andWhere('tag'.$key.'.name = :tag'.$key.' OR tag'.$key.'.id = :tagId'.$key)
                        ->setParameter('tag'.$key, $topic)
                        ->setParameter('tagId'.$key, $topic)
                    ;
                }
            }

            if($this->queryParam($request, 'program') && is_array($this->queryParam($request, 'program')) && count($this->queryParam($request, 'program'))) {

                $programQuery = [];

                foreach($this->queryParam($request, 'program') as $key => $program) {

                    $programQuery[] = 'program'.$key.'.name = :program'.$key.' OR program'.$key.'.id = :programId'.$key;

                    $qb
                        ->leftJoin('p.programs', 'program'.$key)
                        ->setParameter('program'.$key, $program)
                        ->setParameter('programId'.$key, $program)
                    ;
                }

                $qb
                    ->andWhere(implode(' OR ', $programQuery))
                ;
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

            $projects = $qb->getQuery()->getResult();

            $mainTopics = [
                [
                    'id' => 1,
                    'name' => 'Regionale Innovationssysteme (RIS)',
                ],
                [
                    'id' => 2,
                    'name' => 'Industrie',
                ],
                [
                    'id' => 3,
                    'name' => 'Tourismus',
                ],
                [
                    'id' => 4,
                    'name' => 'Sonstige',
                ],
            ];

            $geojson = [
                'type' => 'FeatureCollection',
                'features' => [],
            ];

            foreach($projects as $project) {
                if(!$project->getLng() || !$project->getLat()) {
                    continue;
                }

                $mainTopic = $mainTopics[count($mainTopics) - 1]['id'];

                foreach($project->getTopics()->toArray() as $topic) {

                    if($topic->getName() === 'Innovationsförderung (inkl. RIS)') {
                        $mainTopic = 1;
                        continue;
                    }
                    if($topic->getName() === 'Industrie & Gewerbe') {
                        $mainTopic = 2;
                        continue;
                    }
                    if($topic->getName() === 'Tourismus') {
                        $mainTopic = 3;
                        continue;
                    }
                }

                $geojson['features'][] = [
                    'type' => 'Feature',
                    'properties' => [
                        'id' => $project->getId(),
                        'title' => $project->getTitle(),
                        'mainTopic' => $mainTopic,
                        'topics' => array_map(function ($topic) {
                            return $topic->getId();
                        }, $project->getTopics()->toArray()),
                    ],
                    'geometry' => [
                        'type' => 'Point',
                        'coordinates' => [$project->getLng(), $project->getLat()],
                    ],
                ];
            }

            return $geojson;
        });

        return $this->json($geojson);
    }

    #[Route(path: '/chmos/sync/{id}', name: 'chmos_sync', methods: ['POST'])]
    #[IsGranted('ROLE_EDITOR')]
    #[OA\Response(
        response: 200,
        description: 'Sync CHMOS project',
        content: new OA\JsonContent(
            ref: new Model(type: Inbox::class, groups: ['id', 'inbox'])
        )
    )]
    #[OA\Tag(name: 'Projects')]
    #[Security(name: 'cookieAuth')]
    public function chmosSync(Request $request, EntityManagerInterface $em, NormalizerInterface $normalizer, ChmosService $chmosService): JsonResponse
    {
        try {

            $inboxItem = $chmosService->performProjectUpdate($request->attributes->get('id'), false);

            if(!$inboxItem) {
                return $this->json([], 404);
            }

            $result = $normalizer->normalize($inboxItem, null, [
                'groups' => ['id', 'inbox'],
            ]);

            return $this->json($result);

        } catch (\Exception $exception) {
            return $this->json([
                'exception' => $exception->getMessage(),
            ], 400);
        }
    }



    #[Route(path: '/export/{id}-{_locale}.pdf', name: 'export_pdf', methods: ['GET'])]
    #[OA\Response(
        response: 200,
        description: 'Returns a file',
        content: new OA\MediaType(mediaType: 'application/pdf', schema: new OA\Schema(type: 'string', format: 'binary'))
    )]
    #[OA\Tag(name: 'Financial Supports')]
    public function exportPdf(Request $request, EntityManagerInterface $em,
                              TranslatorInterface $translator): Response
    {
        $project = $em->getRepository(Project::class)
            ->find($request->attributes->get('id'));

        if(!$project) {
            throw $this->createNotFoundException();
        }

        if(!$project->getIsPublic() && !$this->isGranted('ROLE_EDITOR')) {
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

        $mpdf->SetTitle(PvTrans::translate($project, 'title', $request->getLocale()));
        $mpdf->SetDisplayMode('fullpage');
        $mpdf->shrink_tables_to_fit = 1;

        $imagesRaw = PvTrans::translate($project, 'images', $request->getLocale());
        $images = [];

        foreach(($imagesRaw ?: []) as $image) {

            if($image) {
                $file = $em->getRepository(File::class)
                    ->find($image['id']);
                $imagick = new \Imagick();
                $data = stream_get_contents($file->getData());
                $data = count(explode(';base64,', $data)) >= 2 ? explode(';base64,', $data, 2)[1] : $data;
                $imagick->readImageBlob(base64_decode($data));

                $i = tempnam(sys_get_temp_dir(), 'project'.$file->getId());
                file_put_contents($i, $imagick->getImageBlob());

                $images[] = $i;
            }

        }

        $mpdf->WriteHTML($this->renderView('pdf/project.html.twig', [
            'project' => $project,
            'images' => $images,
        ]));

        $extension = 'pdf';
        $fileName = $translator->trans('Projekte')
            .' - '.PvTrans::translate($project, 'title', $request->getLocale())
            .'.'.$extension;
        $fileName = str_replace(['/', '\\'], '-', $fileName);

        $tmpFile = tempnam(sys_get_temp_dir(), 'project'.$project->getId());

        $mpdf->Output($tmpFile, \Mpdf\Output\Destination::FILE);

        $response = $this->file($tmpFile, $fileName, ResponseHeaderBag::DISPOSITION_INLINE);
        $response->headers->set('Content-Type', 'application/pdf');

        $response->deleteFileAfterSend(true);

        return $response;

    }
    
}