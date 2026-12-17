<?php

namespace App\Controller;

use App\Entity\File;
use App\Entity\FinancialSupport;
use App\Service\FinancialSupportService;
use App\Util\PvTrans;
use Doctrine\ORM\EntityManagerInterface;
use Mpdf\Mpdf;
use Nelmio\ApiDocBundle\Attribute\Model;
use Nelmio\ApiDocBundle\Attribute\Security;
use OpenApi\Attributes as OA;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route(path: '/api/v1/financial-supports', name: 'api_financial_supports_')]
class ApiFinancialSupportsController extends AbstractController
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
        name: 'projectType[]',
        description: 'Include only specific project types (both name or id are valid values)',
        in: 'query',
        required: false,
        schema: new OA\Schema(type: 'array', items: new OA\Items(type: 'string')),
    )]
    #[OA\Parameter(
        name: 'excludeProjectType[]',
        description: 'Exclude specific project types (both name or id are valid values)',
        in: 'query',
        required: false,
        schema: new OA\Schema(type: 'array', items: new OA\Items(type: 'string')),
    )]
    #[OA\Parameter(
        name: 'beneficiary[]',
        description: 'Include only specific beneficiaries (both name or id are valid values)',
        in: 'query',
        required: false,
        schema: new OA\Schema(type: 'array', items: new OA\Items(type: 'string')),
    )]
    #[OA\Parameter(
        name: 'excludeBeneficiary[]',
        description: 'Exclude specific beneficiaries (both name or id are valid values)',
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
        name: 'status[]',
        description: 'Return projects by status',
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
        description: 'Returns all financial supports',
        content: new OA\JsonContent(
            type: 'array',
            items: new OA\Items(ref: new Model(type: FinancialSupport::class, groups: ['id', 'financial_support']))
        )
    )]
    #[OA\Tag(name: 'Financial Supports')]
    public function index(Request $request, EntityManagerInterface $em, NormalizerInterface $normalizer): JsonResponse
    {
        $qb = $em->createQueryBuilder();

        $qb
            ->select('DISTINCT p')
            ->from(FinancialSupport::class, 'p')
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
                ->andWhere('(p.name LIKE :term OR p.description LIKE :term OR p.additionalInformation LIKE :term OR p.inclusionCriteria LIKE :term OR p.financingRatio LIKE :term OR p.application LIKE :term OR p.translations LIKE :term)')
                ->setParameter('term', '%'.$this->queryParam($request, 'term').'%');
        }

        if($this->queryParam($request, 'projectType') && is_array($this->queryParam($request, 'projectType')) && count($this->queryParam($request, 'projectType'))) {
            foreach($this->queryParam($request, 'projectType') as $key => $projectType) {
                $qb
                    ->leftJoin('p.projectTypes', 'projectType'.$key)
                    ->andWhere('projectType'.$key.'.name = :projectType'.$key.' OR projectType'.$key.'.id = :projectTypeId'.$key)
                    ->setParameter('projectType'.$key, $projectType)
                    ->setParameter('projectTypeId'.$key, $projectType)
                ;
            }
        }

        if ($this->queryParam($request, 'excludeProjectType') && is_array($this->queryParam($request, 'excludeProjectType')) && count($this->queryParam($request, 'excludeProjectType'))) {
            $excludedProjectTypes = $this->queryParam($request, 'excludeProjectType');

            $qb
                ->leftJoin('p.projectTypes', 'excludeProjectType')
                ->groupBy('p.id')
                ->having('SUM(CASE WHEN excludeProjectType.id IN (:excludedProjectTypes) OR excludeProjectType.name IN (:excludedProjectTypes) THEN 1 ELSE 0 END) = 0')
                ->setParameter('excludedRegions', $excludedProjectTypes);
        }

        if($this->queryParam($request, 'beneficiary') && is_array($this->queryParam($request, 'beneficiary')) && count($this->queryParam($request, 'beneficiary'))) {
            foreach($this->queryParam($request, 'beneficiary') as $key => $beneficiary) {
                $qb
                    ->leftJoin('p.beneficiaries', 'beneficiary'.$key)
                    ->andWhere('beneficiary'.$key.'.name = :beneficiary'.$key.' OR beneficiary'.$key.'.id = :beneficiaryId'.$key)
                    ->setParameter('beneficiary'.$key, $beneficiary)
                    ->setParameter('beneficiaryId'.$key, $beneficiary)
                ;
            }
        }

        if ($this->queryParam($request, 'excludeBeneficiary') && is_array($this->queryParam($request, 'excludeBeneficiary')) && count($this->queryParam($request, 'excludeBeneficiary'))) {
            $excludedBeneficiaries = $this->queryParam($request, 'excludeBeneficiary');

            $qb
                ->leftJoin('p.beneficiaries', 'excludeBeneficiary')
                ->groupBy('p.id')
                ->having('SUM(CASE WHEN excludeBeneficiary.id IN (:excludedBeneficiaries) OR excludeBeneficiary.name IN (:excludedBeneficiaries) THEN 1 ELSE 0 END) = 0')
                ->setParameter('excludedBeneficiaries', $excludedBeneficiaries);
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
            foreach($this->queryParam($request, 'instrument') as $key => $instrument) {
                $qb
                    ->leftJoin('p.instruments', 'instrument'.$key)
                    ->andWhere('instrument'.$key.'.name = :instrument'.$key.' OR instrument'.$key.'.id = :instrumentId'.$key)
                    ->setParameter('instrument'.$key, $instrument)
                    ->setParameter('instrumentId'.$key, $instrument)
                ;
            }
        }

        if ($this->queryParam($request, 'excludeInstrument') && is_array($this->queryParam($request, 'excludeInstrument')) && count($this->queryParam($request, 'excludeInstrument'))) {
            $excludedInstruments = $this->queryParam($request, 'excludeInstrument');

            $qb
                ->leftJoin('p.instruments', 'excludeInstrument')
                ->groupBy('p.id')
                ->having('SUM(CASE WHEN excludeInstrument.id IN (:excludedInstruments) OR excludeInstrument.name IN (:excludedInstruments) THEN 1 ELSE 0 END) = 0')
                ->setParameter('excludedInstruments', $excludedInstruments);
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

        if($this->queryParam($request, 'state') && is_array($this->queryParam($request, 'state')) && count($this->queryParam($request, 'state'))) {
            foreach($this->queryParam($request, 'state') as $key => $state) {
                $qb
                    ->leftJoin('p.states', 'state'.$key)
                    ->andWhere('state'.$key.'.name = :state'.$key.' OR state'.$key.'.id = :stateId'.$key.' OR state'.$key.' IS NULL')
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

                if(!in_array($orderBy, ['id', 'createdAt', 'updatedAt', 'position'])) {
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

        } else {
            $qb
                ->addOrderBy('p.position', \SortDirection::Ascending)
            ;
        }

        if($this->queryParam($request, 'limit')) {
            $qb->setMaxResults($this->queryParam($request, 'limit'));
        }

        if($this->queryParam($request, 'offset')) {
            $qb->setFirstResult($this->queryParam($request, 'offset'));
        }

        $financialSupports = $qb->getQuery()->getResult();

        $result = $normalizer->normalize($financialSupports, null, [
            'groups' => ['id', 'financial_support'],
        ]);

        return $this->json($result);
    }
    
    #[Route(path: '/{id}', name: 'get', methods: ['GET'])]
    #[OA\Response(
        response: 200,
        description: 'Returns a single financial support',
        content: new OA\JsonContent(
            ref: new Model(type: FinancialSupport::class, groups: ['id', 'financial_support'])
        )
    )]
    #[OA\Tag(name: 'Financial Supports')]
    public function find(Request $request, EntityManagerInterface $em, NormalizerInterface $normalizer): JsonResponse
    {
        $financialSupport = $em->getRepository(FinancialSupport::class)
            ->find($request->attributes->get('id'));

        $result = $normalizer->normalize($financialSupport, null, [
            'groups' => ['id', 'financial_support'],
        ]);

        return $this->json($result);
    }
    
    #[Route(path: '', name: 'create', methods: ['POST'])]
    #[IsGranted('ROLE_EDITOR')]
    #[OA\Response(
        response: 200,
        description: 'Create a financial support',
        content: new OA\JsonContent(
            ref: new Model(type: FinancialSupport::class, groups: ['id', 'financial_support'])
        )
    )]
    #[OA\Tag(name: 'Financial Supports')]
    #[Security(name: 'cookieAuth')]
    public function create(Request $request, EntityManagerInterface $em, NormalizerInterface $normalizer, 
                           FinancialSupportService $financialSupportService): JsonResponse
    {
        $payload = json_decode($request->getContent(), true);
        
        if(($errors = $financialSupportService->validateFinancialSupportPayload($payload)) !== true) {
            return $this->json($errors, 400);
        }
        
        $financialSupport = $financialSupportService->createFinancialSupport($payload);

        $result = $normalizer->normalize($financialSupport, null, [
            'groups' => ['id', 'financial_support'],
        ]);

        return $this->json($result);
    }
    
    #[Route(path: '/{id}', name: 'update', methods: ['PUT'])]
    #[IsGranted('ROLE_EDITOR')]
    #[OA\Response(
        response: 200,
        description: 'Update a financial support',
        content: new OA\JsonContent(
            ref: new Model(type: FinancialSupport::class, groups: ['id', 'financial_support'])
        )
    )]
    #[OA\Tag(name: 'Financial Supports')]
    #[Security(name: 'cookieAuth')]
    public function update(Request $request, EntityManagerInterface $em, NormalizerInterface $normalizer,
                           FinancialSupportService $financialSupportService): JsonResponse
    {
        $financialSupport = $em->getRepository(FinancialSupport::class)
            ->find($request->attributes->get('id'));
        
        $payload = json_decode($request->getContent(), true);
        
        if(($errors = $financialSupportService->validateFinancialSupportPayload($payload)) !== true) {
            return $this->json($errors, 400);
        }
        
        $financialSupport = $financialSupportService->updateFinancialSupport($financialSupport, $payload);

        $result = $normalizer->normalize($financialSupport, null, [
            'groups' => ['id', 'financial_support'],
        ]);

        return $this->json($result);
    }
    
    #[Route(path: '/{id}', name: 'delete', methods: ['DELETE'])]
    #[IsGranted('ROLE_EDITOR')]
    #[OA\Response(
        response: 200,
        description: 'Delete a financial support',
        content: new OA\JsonContent(
            type: 'array',
            items: new OA\Items(type: 'string'),
            default: []
        )
    )]
    #[OA\Tag(name: 'Financial Supports')]
    #[Security(name: 'cookieAuth')]
    public function delete(Request $request, EntityManagerInterface $em, NormalizerInterface $normalizer,
                           FinancialSupportService $financialSupportService): JsonResponse
    {
        $financialSupport = $em->getRepository(FinancialSupport::class)
            ->find($request->attributes->get('id'));
        
        $financialSupportService->deleteFinancialSupport($financialSupport);
        
        return $this->json([]);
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
        $financialSupport = $em->getRepository(FinancialSupport::class)
            ->find($request->attributes->get('id'));

        if(!$financialSupport) {
            throw $this->createNotFoundException();
        }

        if(!$financialSupport->getIsPublic() && !$this->isGranted('ROLE_EDITOR')) {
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

        $mpdf->SetTitle(PvTrans::translate($financialSupport, 'name', $request->getLocale()));
        $mpdf->SetDisplayMode('fullpage');
        $mpdf->shrink_tables_to_fit = 1;

        $logo = PvTrans::translate($financialSupport, 'logo', $request->getLocale());

        $file = isset($logo['id'])
            ? $em->getRepository(File::class)->find($logo['id'])
            : null;
        $logo = null;

        if($file) {
            $imagick = new \Imagick();
            $data = stream_get_contents($file->getData());
            $data = count(explode(';base64,', $data)) >= 2 ? explode(';base64,', $data, 2)[1] : $data;
            $imagick->readImageBlob(base64_decode($data));

            $logo = tempnam(sys_get_temp_dir(), 'logo'.$file->getId());
            file_put_contents($logo, $imagick->getImageBlob());
        }

        try {
            $mpdf->WriteHTML($this->renderView('pdf/financial-support.html.twig', [
                'financialSupport' => $financialSupport,
                'logo' => $logo,
            ]));
        } finally {
            if($logo) {
                unlink($logo);
            }
        }

        $extension = 'pdf';
        $fileName = $translator->trans('Finanzhilfen')
            .' - '.PvTrans::translate($financialSupport, 'name', $request->getLocale())
            .'.'.$extension;
        $fileName = str_replace(['/', '\\'], '-', $fileName);

        $tmpFile = tempnam(sys_get_temp_dir(), 'fs'.$financialSupport->getId());

        $mpdf->Output($tmpFile, \Mpdf\Output\Destination::FILE);

        $response = $this->file($tmpFile, $fileName, ResponseHeaderBag::DISPOSITION_INLINE);
        $response->headers->set('Content-Type', 'application/pdf');

        $response->deleteFileAfterSend(true);

        return $response;

    }
    
}
