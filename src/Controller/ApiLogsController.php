<?php

namespace App\Controller;

use App\Service\LogService;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;
use Nelmio\ApiDocBundle\Attribute\Model;
use Nelmio\ApiDocBundle\Attribute\Security;
use OpenApi\Attributes as OA;
use App\Entity\Log;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

#[Route(path: '/api/v1/logs', name: 'api_logs_')]
class ApiLogsController extends AbstractController
{
    use QueryParameterTrait;


    #[Route(path: '/pixel', name: 'pixel', methods: ['GET'])]
    #[OA\Parameter(
        name: 'd',
        description: 'Base64 encoded telemetry data',
        in: 'query',
        required: true,
        schema: new OA\Schema(type: 'string'),
    )]
    #[OA\Response(
        response: 200,
        description: 'Returns a transparent gif',
        content: new OA\MediaType(mediaType: 'image/gif', schema: new OA\Schema(type: 'string', format: 'binary'))
    )]
    #[OA\Tag(name: 'Logs')]
    public function pixel(Request $request, LogService $logService): Response
    {
        $payload = json_decode($this->queryParam($request, 'd'), true);

        $response = new Response();
        $response->setContent(base64_decode('R0lGODlhAQABAJAAAP8AAAAAACH5BAUQAAAALAAAAAABAAEAAAICBAEAOw=='));
        $response->headers->set('Content-Type', 'image/gif');
        $response->headers->addCacheControlDirective('no-cache');
        $response->headers->addCacheControlDirective('must-revalidate');
        $response->setPrivate();

        if(($errors = $logService->validateTelemetryPayload($payload)) !== true) {
            $response->setStatusCode(400);

            return $response;
        }

        $logService->createTelemetry($payload);

        return $response;
    }
    
    #[Route(path: '/telemetry', name: 'telemetry', methods: ['POST'])]
    #[OA\Response(
        response: 200,
        description: 'Returns an empty array',
        content: new OA\JsonContent(
            type: 'array',
            items: new OA\Items(type: 'string'),
            default: []
        )
    )]
    #[OA\Tag(name: 'Logs')]
    public function telemetry(Request $request, LogService $logService): Response
    {
        $payload = json_decode($request->getContent(), true);

        if(($errors = $logService->validateTelemetryPayload($payload)) !== true) {
            return $this->json($errors, 400);
        }

        $logService->createTelemetry($payload);

        return $this->json([]);
    }

    #[Route(path: '', name: 'index', methods: ['GET'])]
    #[IsGranted('ROLE_EDITOR')]
    #[OA\Parameter(
        name: 'term',
        description: 'Search term',
        in: 'query',
        required: false,
        schema: new OA\Schema(type: 'string'),
    )]
    #[OA\Parameter(
        name: 'createdAtFrom',
        description: 'Created at from',
        in: 'query',
        required: false,
        schema: new OA\Schema(type: 'string'),
    )]
    #[OA\Parameter(
        name: 'createdAtTo',
        description: 'Created at to',
        in: 'query',
        required: false,
        schema: new OA\Schema(type: 'string'),
    )]
    #[OA\Parameter(
        name: 'type[]',
        description: 'Include only specific log types',
        in: 'query',
        required: false,
        schema: new OA\Schema(type: 'array', items: new OA\Items(type: 'string')),
    )]
    #[OA\Parameter(
        name: 'context[]',
        description: 'Include only specific log contexts',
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
        description: 'Returns all logs',
        content: new OA\JsonContent(
            type: 'array',
            items: new OA\Items(ref: new Model(type: Log::class, groups: ['id', 'log']))
        )
    )]
    #[OA\Tag(name: 'Logs')]
    #[Security(name: 'cookieAuth')]
    public function index(Request $request, EntityManagerInterface $em,
                          NormalizerInterface $normalizer): JsonResponse
    {
        $qb = $em->createQueryBuilder();

        $qb
            ->select('e')
            ->from(Log::class, 'e')
        ;

        if($this->queryParam($request, 'term')) {
            $qb
                ->andWhere('(e.message LIKE :term OR e.data LIKE :term OR e.message LIKE :term OR e.meta LIKE :term)')
                ->setParameter('term', '%'.$this->queryParam($request, 'term').'%');
        }

        if($this->queryParam($request, 'createdAtFrom') || $this->queryParam($request, 'createdAtTo')) {
            $qb
                ->andWhere('e.createdAt >= :createdAtFrom AND e.createdAt <= :createdAtTo')
                ->setParameter('createdAtFrom', $this->queryParam($request, 'createdAtFrom') ?? '2020-01-01 00:00:00')
                ->setParameter('createdAtTo', $this->queryParam($request, 'createdAtTo') ?? (new \DateTime('now'))->format('Y-m-d H:i:s'));
            ;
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

        if($this->queryParam($request, 'context') && !is_array($this->queryParam($request, 'context'))) {
            $qb
                ->andWhere('e.context = :context')
                ->setParameter('context', $this->queryParam($request, 'context'))
            ;
        }

        if($this->queryParam($request, 'context') && is_array($this->queryParam($request, 'context'))) {
            $qb
                ->andWhere('e.context IN (:contexts)')
                ->setParameter('contexts', $this->queryParam($request, 'context'))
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

                if(!in_array($orderBy, ['id', 'createdAt'])) {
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
                ->addOrderBy('e.id', \SortDirection::Descending)
            ;
        }

        $logs = $qb->getQuery()->getResult();

        $result = $normalizer->normalize($logs, null, [
            'groups' => ['id', 'log'],
        ]);

        return $this->json($result);
    }
    
    #[Route(path: '/{id}', name: 'get', methods: ['GET'])]
    #[IsGranted('ROLE_EDITOR')]
    #[OA\Response(
        response: 200,
        description: 'Returns a single log',
        content: new OA\JsonContent(
            ref: new Model(type: Log::class, groups: ['id', 'log'])
        )
    )]
    #[OA\Tag(name: 'Logs')]
    #[Security(name: 'cookieAuth')]
    public function find(Request $request, EntityManagerInterface $em,
                         NormalizerInterface $normalizer): JsonResponse
    {
        $log = $em->getRepository(Log::class)
            ->find($request->attributes->get('id'));

        $result = $normalizer->normalize($log, null, [
            'groups' => ['id', 'log'],
        ]);

        return $this->json($result);
    }
    
    #[Route(path: '', name: 'create', methods: ['POST'])]
    #[IsGranted('ROLE_SUPER_ADMIN')]
    #[OA\Response(
        response: 200,
        description: 'Create a log',
        content: new OA\JsonContent(
            ref: new Model(type: Log::class, groups: ['id', 'log'])
        )
    )]
    #[OA\Tag(name: 'Logs')]
    #[Security(name: 'cookieAuth')]
    public function create(Request $request, NormalizerInterface $normalizer, LogService $logService): JsonResponse
    {
        $payload = json_decode($request->getContent(), true);

        if(($errors = $logService->validateLogPayload($payload)) !== true) {
            return $this->json($errors, 400);
        }

        $log = $logService->createLog($payload);

        $result = $normalizer->normalize($log, null, [
            'groups' => ['id', 'log'],
        ]);

        return $this->json($result);
    }
    
    #[Route(path: '/{id}', name: 'update', methods: ['PUT'])]
    #[IsGranted('ROLE_SUPER_ADMIN')]
    #[OA\Response(
        response: 200,
        description: 'Update a log',
        content: new OA\JsonContent(
            ref: new Model(type: Log::class, groups: ['id', 'log'])
        )
    )]
    #[OA\Tag(name: 'Logs')]
    #[Security(name: 'cookieAuth')]
    public function update(Request $request, EntityManagerInterface $em,
                           NormalizerInterface $normalizer, LogService $logService): JsonResponse
    {
        $log = $em->getRepository(Log::class)
            ->find($request->attributes->get('id'));

        $payload = json_decode($request->getContent(), true);

        if(($errors = $logService->validateLogPayload($payload)) !== true) {
            return $this->json($errors, 400);
        }

        $log = $logService->updateLog($log, $payload);

        $result = $normalizer->normalize($log, null, [
            'groups' => ['id', 'log'],
        ]);

        return $this->json($result);
    }
    
    #[Route(path: '/{id}', name: 'delete', methods: ['DELETE'])]
    #[IsGranted('ROLE_SUPER_ADMIN')]
    #[OA\Response(
        response: 200,
        description: 'Delete a log',
        content: new OA\JsonContent(
            type: 'array',
            items: new OA\Items(type: 'string'),
            default: []
        )
    )]
    #[OA\Tag(name: 'Logs')]
    #[Security(name: 'cookieAuth')]
    public function delete(Request $request, EntityManagerInterface $em, LogService $logService): JsonResponse
    {
        $log = $em->getRepository(Log::class)
            ->find($request->attributes->get('id'));

        $logService->deleteLog($log);

        return $this->json([]);
    }
}