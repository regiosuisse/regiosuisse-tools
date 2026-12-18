<?php

namespace App\Controller;

use App\Entity\Project;
use App\Entity\ProjectCollection;
use App\Service\ProjectCollectionService;
use Doctrine\DBAL\Types\Types;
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

#[Route(path: '/api/v1/project-collections', name: 'api_project_collections_')]
class ApiProjectCollectionsController extends AbstractController
{
    
    #[Route(path: '', name: 'index', methods: ['GET'])]
    #[OA\Response(
        response: 200,
        description: 'Returns all project collections',
        content: new OA\JsonContent(
            type: 'array',
            items: new OA\Items(ref: new Model(type: ProjectCollection::class, groups: ['id', 'project_collection']))
        )
    )]
    #[OA\Tag(name: 'Project Collections')]
    public function index(EntityManagerInterface $em, NormalizerInterface $normalizer): JsonResponse
    {
        $projectCollections = $em->getRepository(ProjectCollection::class)->findAll();

        $result = $normalizer->normalize($projectCollections, null, [
            'groups' => ['id', 'project_collection'],
        ]);

        return $this->json($result);
    }
    
    #[Route(path: '/{id}', name: 'get', methods: ['GET'])]
    #[OA\Response(
        response: 200,
        description: 'Returns a single project collection',
        content: new OA\JsonContent(
            ref: new Model(type: ProjectCollection::class, groups: ['id', 'project_collection'])
        )
    )]
    #[OA\Tag(name: 'Project Collections')]
    public function find(Request $request, EntityManagerInterface $em, NormalizerInterface $normalizer): JsonResponse
    {
        $projectCollection = $em->getRepository(ProjectCollection::class)
            ->find($request->attributes->get('id'));

        $result = $normalizer->normalize($projectCollection, null, [
            'groups' => ['id', 'project_collection'],
        ]);

        return $this->json($result);
    }
    
    #[Route(path: '', name: 'create', methods: ['POST'])]
    #[IsGranted('ROLE_EDITOR')]
    #[OA\Response(
        response: 200,
        description: 'Create a project collection',
        content: new OA\JsonContent(
            ref: new Model(type: ProjectCollection::class, groups: ['id', 'project_collection'])
        )
    )]
    #[OA\Tag(name: 'Project Collections')]
    #[Security(name: 'cookieAuth')]
    public function create(Request $request, EntityManagerInterface $em, NormalizerInterface $normalizer, 
                           ProjectCollectionService $projectCollectionService): JsonResponse
    {
        $payload = json_decode($request->getContent(), true);
        
        if(($errors = $projectCollectionService->validateProjectCollectionPayload($payload)) !== true) {
            return $this->json($errors, 400);
        }
        
        $projectCollection = $projectCollectionService->createProjectCollection($payload);

        $result = $normalizer->normalize($projectCollection, null, [
            'groups' => ['id', 'project_collection'],
        ]);

        return $this->json($result);
    }
    
    #[Route(path: '/{id}', name: 'update', methods: ['PUT'])]
    #[IsGranted('ROLE_EDITOR')]
    #[OA\Response(
        response: 200,
        description: 'Update a project collection',
        content: new OA\JsonContent(
            ref: new Model(type: ProjectCollection::class, groups: ['id', 'project_collection'])
        )
    )]
    #[OA\Tag(name: 'Project Collections')]
    #[Security(name: 'cookieAuth')]
    public function update(Request $request, EntityManagerInterface $em, NormalizerInterface $normalizer,
                           ProjectCollectionService $projectCollectionService): JsonResponse
    {
        $projectCollection = $em->getRepository(ProjectCollection::class)
            ->find($request->attributes->get('id'));
        
        $payload = json_decode($request->getContent(), true);
        
        if(($errors = $projectCollectionService->validateProjectCollectionPayload($payload)) !== true) {
            return $this->json($errors, 400);
        }
        
        $projectCollection = $projectCollectionService->updateProjectCollection($projectCollection, $payload);

        $result = $normalizer->normalize($projectCollection, null, [
            'groups' => ['id', 'project_collection'],
        ]);

        return $this->json($result);
    }
    
    #[Route(path: '/{id}', name: 'delete', methods: ['DELETE'])]
    #[IsGranted('ROLE_EDITOR')]
    #[OA\Response(
        response: 200,
        description: 'Delete a project collection',
        content: new OA\JsonContent(
            type: 'array',
            items: new OA\Items(type: 'string'),
            default: []
        )
    )]
    #[OA\Tag(name: 'Project Collections')]
    #[Security(name: 'cookieAuth')]
    public function delete(Request $request, EntityManagerInterface $em, NormalizerInterface $normalizer,
                           ProjectCollectionService $projectCollectionService): JsonResponse
    {
        $projectCollection = $em->getRepository(ProjectCollection::class)
            ->find($request->attributes->get('id'));
        
        $projectCollectionService->deleteProjectCollection($projectCollection);
        
        return $this->json([]);
    }
    
    #[Route(path: '/public/{id}', name: 'public', methods: ['GET'])]
    #[OA\Response(
        response: 200,
        description: 'Returns projects for a given project collection',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'title', type: 'string'),
                new OA\Property(
                    property: 'projects',
                    type: 'array',
                    items: new OA\Items(ref: new Model(type: Project::class, groups: ['id', 'project']))
                ),
            ],
            type: 'object'
        )
    )]
    #[OA\Tag(name: 'Project Collections')]
    public function publicAction(Request $request, EntityManagerInterface $em, NormalizerInterface $normalizer): JsonResponse
    {
        $projectCollection = $em
            ->getRepository(ProjectCollection::class)
            ->find($request->attributes->get('id'));
        
        if(!$projectCollection) {
            throw $this->createNotFoundException();
        }
        
        $result = [
            'title' => $projectCollection->getTitle(),
            'projects' => [],
        ];
        
        if(!$projectCollection->getIsDynamic()) {

            foreach($projectCollection->getSelection() as $selection) {

                $project = $em->getRepository(Project::class)
                    ->find($selection['id']);

                if(!$project || !$project->getIsPublic()) {
                    continue;
                }

                $result['projects'][] = $normalizer->normalize($project, null, [
                    'groups' => ['id', 'project', 'topic', 'program', 'instrument', 'state', 'country', 'geographic_region', 'business_sector'],
                ]);

            }

            return $this->json($result);

        }

        $qb = $em->getRepository(Project::class)
            ->createQueryBuilder('project')
            ->select('DISTINCT project')
            ->andWhere('project.isPublic = TRUE')
        ;

        $startDateQuery = [];
        $endDateQuery = [];

        foreach($projectCollection->getFilters() as $key => $filter) {

            if($filter['type'] === 'startDate') {
                $startDateQuery[] = '(project.startDate >= :startDateFrom'.$key.' AND project.startDate < :startDateTo'.$key.')';
                $qb->setParameter('startDateFrom'.$key, new \DateTime($filter['value']), Types::DATETIME_MUTABLE);
                $qb->setParameter('startDateTo'.$key, (new \DateTime($filter['value']))->modify('+1 year'), Types::DATETIME_MUTABLE);
            }

            if($filter['type'] === 'endDate') {
                $endDateQuery[] = '(project.endDate >= :endDateFrom'.$key.' AND project.endDate < :endDateTo'.$key.')';
                $qb->setParameter('endDateFrom'.$key, new \DateTime($filter['value']), Types::DATETIME_MUTABLE);
                $qb->setParameter('endDateTo'.$key, (new \DateTime($filter['value']))->modify('+1 year'), Types::DATETIME_MUTABLE);
            }

            if($filter['type'] === 'topic') {
                $qb->leftJoin('project.topics', 'topic'.$key);
                $qb->andWhere(':topic'.$key.' = topic'.$key.'.name');
                $qb->setParameter('topic'.$key, $filter['value']);
            }

            if($filter['type'] === 'state') {
                $qb->leftJoin('project.states', 'state'.$key);
                $qb->andWhere(':state'.$key.' = state'.$key.'.name');
                $qb->setParameter('state'.$key, $filter['value']);
            }

            if($filter['type'] === 'instrument') {
                $qb->leftJoin('project.instruments', 'instrument'.$key);
                $qb->andWhere(':instrument'.$key.' = instrument'.$key.'.name');
                $qb->setParameter('instrument'.$key, $filter['value']);
            }

            if($filter['type'] === 'program') {
                $qb->leftJoin('project.programs', 'program'.$key);
                $qb->andWhere(':program'.$key.' = program'.$key.'.name');
                $qb->setParameter('program'.$key, $filter['value']);
            }

            if($filter['type'] === 'geographicRegion') {
                $qb->leftJoin('project.geographicRegions', 'geographicRegion'.$key);
                $qb->andWhere(':geographicRegion'.$key.' = geographicRegion'.$key.'.name');
                $qb->setParameter('geographicRegion'.$key, $filter['value']);
            }

            if($filter['type'] === 'businessSector') {
                $qb->leftJoin('project.businessSectors', 'businessSector'.$key);
                $qb->andWhere(':businessSector'.$key.' = businessSector'.$key.'.name');
                $qb->setParameter('businessSector'.$key, $filter['value']);
            }

        }

        if(count($startDateQuery)) {
            $qb->andWhere(implode(' OR ', $startDateQuery));
        }

        if(count($endDateQuery)) {
            $qb->andWhere(implode(' OR ', $endDateQuery));
        }

        $projects = $qb->getQuery()->getResult();

        foreach($projects as $project) {

            $result['projects'][] = $normalizer->normalize($project, null, [
                'groups' => ['id', 'project', 'topic', 'program', 'instrument', 'state', 'country', 'geographic_region', 'business_sector'],
            ]);

        }

        return $this->json($result);
        
    }
    
}