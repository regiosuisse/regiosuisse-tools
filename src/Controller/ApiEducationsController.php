<?php

namespace App\Controller;

use App\Service\EducationService;
use Doctrine\ORM\EntityManagerInterface;
use Nelmio\ApiDocBundle\Attribute\Model;
use Nelmio\ApiDocBundle\Attribute\Security;
use OpenApi\Attributes as OA;
use App\Entity\Education;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

#[Route(path: '/api/v1/educations', name: 'api_educations_')]
class ApiEducationsController extends AbstractController
{
    use QueryParameterTrait;

    
    #[Route(path: '', name: 'index', methods: ['GET'])]
    #[OA\Parameter(
        name: 'term',
        description: 'Search term',
        in: 'query',
        required: false,
        schema: new OA\Schema(type: 'string'),
    )]
    #[OA\Parameter(
        name: 'educationType[]',
        description: 'Include only specific education types (both name or id are valid values)',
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
        description: 'Returns all educations',
        content: new OA\JsonContent(
            type: 'array',
            items: new OA\Items(ref: new Model(type: Education::class, groups: ['id', 'education']))
        )
    )]
    #[OA\Tag(name: 'Educations')]
    public function index(Request $request, EntityManagerInterface $em,
                          NormalizerInterface $normalizer): JsonResponse
    {
        $qb = $em->createQueryBuilder();

        $qb
            ->select('DISTINCT e')
            ->from(Education::class, 'e')
        ;

        if(!$this->isGranted('ROLE_EDITOR')) {
            $qb->andWhere('e.isPublic = TRUE');
        }

        if($this->queryParam($request, 'term')) {
            $qb
                ->andWhere('(e.name LIKE :term OR e.description LIKE :term OR e.text LIKE :term OR e.translations LIKE :term)')
                ->setParameter('term', '%'.$this->queryParam($request, 'term').'%');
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

        if($this->queryParam($request, 'educationType') && is_array($this->queryParam($request, 'educationType')) && count($this->queryParam($request, 'educationType'))) {
            foreach($this->queryParam($request, 'educationType') as $key => $educationType) {
                $qb
                    ->leftJoin('e.educationTypes', 'educationType'.$key)
                    ->andWhere('educationType'.$key.'.name = :educationType'.$key.' OR educationType'.$key.'.id = :educationTypeId'.$key)
                    ->setParameter('educationType'.$key, $educationType)
                    ->setParameter('educationTypeId'.$key, $educationType)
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

                if(!in_array($orderBy, ['id', 'createdAt', 'updatedAt'])) {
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
                ->addOrderBy('e.name', \SortDirection::Ascending)
            ;
        }

        $educations = $qb->getQuery()->getResult();

        $result = $normalizer->normalize($educations, null, [
            'groups' => ['id', 'education', 'education_type', 'language', 'location'],
        ]);

        return $this->json($result);
    }
    
    #[Route(path: '/{id}', name: 'get', methods: ['GET'])]
    #[OA\Response(
        response: 200,
        description: 'Returns a single education',
        content: new OA\JsonContent(
            ref: new Model(type: Education::class, groups: ['id', 'education'])
        )
    )]
    #[OA\Tag(name: 'Educations')]
    public function find(Request $request, EntityManagerInterface $em,
                         NormalizerInterface $normalizer): JsonResponse
    {
        $education = $em->getRepository(Education::class)
            ->find($request->attributes->get('id'));

        $result = $normalizer->normalize($education, null, [
            'groups' => ['id', 'education', 'education_type', 'language', 'location'],
        ]);

        return $this->json($result);
    }
    
    #[Route(path: '', name: 'create', methods: ['POST'])]
    #[IsGranted('ROLE_EDITOR')]
    #[OA\Response(
        response: 200,
        description: 'Create an education',
        content: new OA\JsonContent(
            ref: new Model(type: Education::class, groups: ['id', 'education'])
        )
    )]
    #[OA\Tag(name: 'Educations')]
    #[Security(name: 'cookieAuth')]
    public function create(Request $request, EntityManagerInterface $em,
                           NormalizerInterface $normalizer, EducationService $educationService): JsonResponse
    {
        $payload = json_decode($request->getContent(), true);

        if(($errors = $educationService->validateEducationPayload($payload)) !== true) {
            return $this->json($errors, 400);
        }

        $education = $educationService->createEducation($payload);

        $result = $normalizer->normalize($education, null, [
            'groups' => ['id', 'education'],
        ]);

        return $this->json($result);
    }
    
    #[Route(path: '/{id}', name: 'update', methods: ['PUT'])]
    #[IsGranted('ROLE_EDITOR')]
    #[OA\Response(
        response: 200,
        description: 'Update an education',
        content: new OA\JsonContent(
            ref: new Model(type: Education::class, groups: ['id', 'education'])
        )
    )]
    #[OA\Tag(name: 'Educations')]
    #[Security(name: 'cookieAuth')]
    public function update(Request $request, EntityManagerInterface $em,
                           NormalizerInterface $normalizer, EducationService $educationService): JsonResponse
    {
        $education = $em->getRepository(Education::class)
            ->find($request->attributes->get('id'));

        $payload = json_decode($request->getContent(), true);

        if(($errors = $educationService->validateEducationPayload($payload)) !== true) {
            return $this->json($errors, 400);
        }

        $education = $educationService->updateEducation($education, $payload);

        $result = $normalizer->normalize($education, null, [
            'groups' => ['id', 'education'],
        ]);

        return $this->json($result);
    }
    
    #[Route(path: '/{id}', name: 'delete', methods: ['DELETE'])]
    #[IsGranted('ROLE_EDITOR')]
    #[OA\Response(
        response: 200,
        description: 'Delete an education',
        content: new OA\JsonContent(
            type: 'array',
            items: new OA\Items(type: 'string'),
            default: []
        )
    )]
    #[OA\Tag(name: 'Educations')]
    #[Security(name: 'cookieAuth')]
    public function delete(Request $request, EntityManagerInterface $em,
                           NormalizerInterface $normalizer, EducationService $educationService): JsonResponse
    {
        $education = $em->getRepository(Education::class)
            ->find($request->attributes->get('id'));

        $educationService->deleteEducation($education);

        return $this->json([]);
    }
    
}